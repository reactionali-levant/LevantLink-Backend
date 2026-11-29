<?php

namespace App\Services\Order\Actions;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Invoice\InvoiceService;
use App\Services\Order\OrderInvoicing;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateReactivationOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly ServiceInterface $serviceRepository,
        private readonly InvoiceService $invoiceService,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            /** @var DeviceAccount $account */
            $account = DeviceAccount::with(['baseSubscription.subscription', 'customer'])
                ->findOrFail($data['device_account_id']);

            if ($account->status !== DeviceAccountsStatusEnum::SUSPENDED) {
                throw new Exception(__('order.account_must_be_suspended_to_reactivate'));
            }

            if ($this->repository->hasOpenReactivationOrder($account->id))
                throw new Exception(__('order.pending_reactivation_order_exists'));


            $cancelledInvoiceStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::CANCELLED->value);
            $orderInvoiceTypeId       = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::ORDER_INVOICE->value);
            $monthlyInvoiceTypeId     = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::MONTHLY_INVOICE->value);
            $pendingOrderStatusId     = OrderStatusEnum::PENDING->value;

            $pendingMonthlyInvoice = Invoice::where('device_account_id', $account->id)
                ->where('invoice_type_id', $monthlyInvoiceTypeId)
                ->whereIn('invoice_status_id', [InvoiceStatusEnum::PENDING->id(), InvoiceStatusEnum::DUE->id()])
                ->where('due_at', '>', Carbon::today()->format("Y-m-d"))
                ->latest('id')
                ->first();

            if ($pendingMonthlyInvoice) {
                $pendingMonthlyInvoice->update([
                    'invoice_status_id' => $cancelledInvoiceStatusId,
                ]);
                $this->invoiceService->createMonthlyInvoice($account, $account->expiry);
            }

            $customerId = $account->customer_id;

            $reactivationService = $this->serviceRepository->findById(StaticSystemServiceEnum::REACTIVATION->value);
            if (! $reactivationService) {
                throw new Exception(__('order.reactive_service_not_found'));
            }

            $daysDifferenceService = $this->serviceRepository->findById(StaticSystemServiceEnum::DAYS_DIFFERENCE->value);
            if (! $daysDifferenceService) {
                throw new Exception(__('order.days_difference_service_not_found'));
            }

            $registrationPrice = (float) ($reactivationService->price ?? 0.00);

            $daysDifference = $this->orderInvoicing->remainingDaysUntilExpiry($account);

            $baseSubscription = $account->baseSubscription?->subscription;
            $subscriptionPrice = (float) ($baseSubscription->price ?? 0.00);

            $daysDifferencePrice = ($daysDifference > 0 && $subscriptionPrice > 0)
                ? round(($subscriptionPrice / 30) * $daysDifference, 2)
                : 0.00;

            $items = [
                [
                    'service_id' => $reactivationService->id,
                    'quantity'   => 1,
                    'price'      => $registrationPrice,
                ],
            ];

            if ($daysDifference > 0 && $daysDifferencePrice > 0) {
                $items[] = [
                    'service_id' => $daysDifferenceService->id,
                    'quantity'   => $daysDifference,
                    'price'      => $daysDifferencePrice,
                ];
            }

            $totalInvoiceAmount = array_sum(array_column($items, 'price'));

            $newInvoice = Invoice::create([
                'customer_id'       => $customerId,
                'device_account_id' => $account->id,
                'invoice_type_id'   => $orderInvoiceTypeId,
                'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
                'real_total'        => null,
                'total'             => $totalInvoiceAmount,
                'due_at'            => now()->toDateString(),
                'note'              => 'فاتورة طلب إعادة تفعيل',
            ]);

            foreach ($items as $item) {
                $newInvoice->items()->create([
                    'service_id'      => $item['service_id'],
                    'device_model_id' => null,
                    'quantity'        => $item['quantity'],
                    'price'           => $item['price'],
                ]);
            }

            $reactivationOrderTypeId = StaticOrderTypeEnum::REACTIVATION->value;

            $order = Order::create([
                'customer_id'        => $customerId,
                'account_id'         => $account->id,
                'customer_device_id' => $account->customer_device_id,
                'invoice_id'         => $newInvoice->id,
                'order_type_id'      => $reactivationOrderTypeId,
                'status_id'          => $pendingOrderStatusId,
            ]);

            $order->load([
                'customer',
                'account',
                'status',
                'invoice.items.service',
            ]);

            return $order;
        });
    }
}
