<?php

namespace App\Services\Order\Actions;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\DeviceStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Invoice\Invoice;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Order\OrderLogInterface;
use App\Services\Invoice\InvoiceService;
use App\Services\Order\OrderInvoicing;
use App\Services\Order\OrderLookup;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class AdvanceOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceInterface $invoiceRepository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly OrderLogInterface $orderLogRepository,
        private readonly CustomerDeviceInterface $customerDeviceRepository,
        private readonly InvoiceService $invoiceService,
        private readonly OrderLookup $orderLookup,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = $this->orderLookup->findOrderOrFail($orderId);

            $currentStatus = OrderStatusEnum::tryFrom($order->status_id);
            if (! $currentStatus) {
                throw new Exception(__('order.invalid_status'));
            }
            if ($order->status_id == OrderStatusEnum::COMPLETED->value)
                throw new Exception(__('order.cannot_update_completed_order'));

            $nextStatus = $currentStatus->nextStepForOrderType($order->order_type_id);
            if (! $nextStatus) {
                throw new Exception(__('order.cannot_step_forward'));
            }

            if ($currentStatus === OrderStatusEnum::WAREHOUSE) {
                $this->validateWarehouseStep($order);
            }

            if ($nextStatus === OrderStatusEnum::COMPLETED) {
                $this->validateOrderPayment($order);
            }

            $this->repository->update($order->id, [
                'status_id' => $nextStatus->value,
            ]);

            $this->orderLogRepository->create([
                'order_id'      => $order->id,
                'old_status_id' => $currentStatus->value,
                'new_status_id' => $nextStatus->value,
                'created_by_id' => Auth::id(),
            ]);

            $order->status_id = $nextStatus->value;

            $this->handleStatusChange($order, $nextStatus);

            return $order->fresh([
                'status',
                'invoice',
                'customer',
                'account',
                'customerDevice',
                'customerDevices',
                'orderUpdates.oldService',
                'orderUpdates.newService',
            ]);
        });
    }

    private function validateOrderPayment(Order $order): void
    {
        $order->loadMissing('invoice');

        if (! $order->invoice) {
            throw new Exception(__('order.invoice_not_found'));
        }

        $paidStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::PAID->value);

        if (! $paidStatusId || $order->invoice->invoice_status_id !== $paidStatusId) {
            throw new Exception(__('order.payment_required_for_this_stage'));
        }
    }

    private function validateWarehouseStep(Order $order): void
    {
        $order->loadMissing(['orderPurchases', 'customerDevices.deviceModel']);

        $expectedQuantity   = (int) $order->orderPurchases->sum('quantity');
        $actualDevicesCount = $order->customerDevices->count();

        if ($actualDevicesCount !== $expectedQuantity) {
            throw new Exception(__('order.devices_count_mismatch', [
                'expected' => $expectedQuantity,
                'actual'   => $actualDevicesCount,
            ]));
        }
    }

    private function handleStatusChange(Order $order, OrderStatusEnum $status): void
    {
        match ($status) {
            OrderStatusEnum::CHECK_PAYMENT => $this->handlePaymentStep($order),
            OrderStatusEnum::COMPLETED => $this->handleCompleted($order),
            default => null,
        };
    }

    private function handlePaymentStep(Order $order): void
    {
        if ((int) $order->order_type_id !== StaticOrderTypeEnum::CHANGE_SUBSCRIPTION->value) {
            return;
        }

        $this->applyChangeSubscription($order);
    }

    private function applyChangeSubscription(Order $order): void
    {
        $order->loadMissing(['account.baseSubscription', 'orderUpdates']);

        $account = $order->account;
        $orderUpdate = $order->orderUpdates->first();

        if (! $account || ! $orderUpdate) {
            throw new Exception(__('order.change_subscription_data_not_found'));
        }

        $baseSubscription = $account->baseSubscription;
        if (! $baseSubscription) {
            throw new Exception(__('order.account_has_no_base_subscription'));
        }

        $baseSubscription->update([
            'subscription_id' => $orderUpdate->new_service_id,
        ]);

        $pendingStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::PENDING->value);
        $cancelledStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::CANCELLED->value);
        $monthlyTypeId = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::MONTHLY_INVOICE->value);

        if ($pendingStatusId && $cancelledStatusId && $monthlyTypeId) {
            Invoice::where('device_account_id', $account->id)
                ->where('invoice_type_id', $monthlyTypeId)
                ->where('invoice_status_id', $pendingStatusId)
                ->whereDate('due_at', '>', now()->toDateString())
                ->update([
                    'invoice_status_id' => $cancelledStatusId,
                ]);
        }

        $account->load(['deviceAccountServices.subscription']);
        $this->invoiceService->createMonthlyInvoice($account);
    }

    private function handleCompleted(Order $order): void
    {
        $order->loadMissing([
            'invoice.items.service',
            'customerDevices.device',
            'customerDevice',
            'account.baseSubscription.subscription',
        ]);

        match (StaticOrderTypeEnum::tryFrom((int) $order->order_type_id)) {
            StaticOrderTypeEnum::PURCHASE => $this->handlePurchaseCompleted($order),
            StaticOrderTypeEnum::ADD_DEVICE => $this->handleAddDeviceCompleted($order),
            StaticOrderTypeEnum::ACTIVATION, StaticOrderTypeEnum::REACTIVATION => $this->handleActivationCompleted($order),
            StaticOrderTypeEnum::SUSPEND => $order->account?->update([
                'status' => DeviceAccountsStatusEnum::SUSPENDED->value,
            ]),
            StaticOrderTypeEnum::TERMINATION => $order->account?->update([
                'status' => DeviceAccountsStatusEnum::TERMINATED->value,
            ]),
            StaticOrderTypeEnum::INSTALLATION => null,
            StaticOrderTypeEnum::CHANGE_SUBSCRIPTION => null,
            default => null,
        };
    }

    private function handlePurchaseCompleted(Order $order): void
    {
        foreach ($order->customerDevices as $customerDevice) {
            if ($customerDevice->device) {
                $customerDevice->device->update([
                    'status' => DeviceStatusEnum::SOLD->value,
                ]);
            }

            $this->customerDeviceRepository->updateStatus(
                $customerDevice->id,
                CustomerDeviceStatusEnum::APPROVED->value
            );
        }
    }

    private function handleAddDeviceCompleted(Order $order): void
    {
        if ($order->customerDevice) {
            $this->customerDeviceRepository->updateStatus(
                $order->customerDevice->id,
                CustomerDeviceStatusEnum::APPROVED->value
            );
        }
    }

    private function handleActivationCompleted(Order $order): void
    {
        $order->account?->update([
            'status' => DeviceAccountsStatusEnum::ACTIVE->value,
        ]);

        if (! $this->restoreCancelledMonthlyInvoice($order)) {
            $this->createMonthlyInvoiceForCompletedOrder($order);
        }
    }

    private function restoreCancelledMonthlyInvoice(Order $order): bool
    {
        if (! $order->account_id) {
            return false;
        }

        $monthlyTypeId = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::MONTHLY_INVOICE->value);
        $cancelledStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::CANCELLED->value);
        $pendingStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::PENDING->value);

        if (! $monthlyTypeId || ! $cancelledStatusId || ! $pendingStatusId) {
            return false;
        }

        $previousCancelledInvoice = Invoice::where('device_account_id', $order->account_id)
            ->where('invoice_type_id', $monthlyTypeId)
            ->where('invoice_status_id', $cancelledStatusId)
            ->latest('id')
            ->first();

        if (! $previousCancelledInvoice) {
            return false;
        }

        $this->invoiceRepository->update($previousCancelledInvoice->id, [
            'invoice_status_id' => $pendingStatusId,
        ]);

        return true;
    }

    private function createMonthlyInvoiceForCompletedOrder(Order $order): void
    {
        $monthlyInvoiceTypeId = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::MONTHLY_INVOICE->value);
        $dueStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::DUE->id());

        if (! $monthlyInvoiceTypeId || ! $dueStatusId) {
            return;
        }

        $subscription = $order->account?->baseSubscription?->subscription()->sharedLock()->first();

        if (is_null($subscription)) {
            return;
        }

        $price = (float) ($subscription->price ?? 0);
        $monthlyInvoice = $this->invoiceRepository->create([
            'customer_id'       => $order->customer_id,
            'device_account_id' => $order->account_id,
            'invoice_type_id'   => $monthlyInvoiceTypeId,
            'invoice_status_id' => $dueStatusId,
            'total'             => $price,
            'due_at'            => now()->addDays(28)->toDateString(),
            'discount'          => 0,
        ]);

        $this->invoiceItemRepository->create([
            'invoice_id'      => $monthlyInvoice->id,
            'service_id'      => $subscription->id,
            'device_model_id' => null,
            'quantity'        => 1,
            'price'           => $price,
        ]);
    }
}
