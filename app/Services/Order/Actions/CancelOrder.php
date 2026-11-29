<?php

namespace App\Services\Order\Actions;

use App\Enums\DeviceStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Device\DeviceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Services\Order\OrderInvoicing;
use App\Services\Order\OrderLookup;
use Exception;
use Illuminate\Support\Facades\DB;

final class CancelOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceInterface $invoiceRepository,
        private readonly CustomerDeviceInterface $customerDeviceRepository,
        private readonly DeviceInterface $deviceRepository,
        private readonly OrderLookup $orderLookup,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(int $orderId, ?string $cancelNote = null): Order
    {
        return DB::transaction(function () use ($orderId, $cancelNote) {
            $order = $this->orderLookup->findOrderOrFail($orderId);

            if ($order->status_id === OrderStatusEnum::CANCELLED->value) {
                throw new Exception(__('order.already_cancelled'));
            }

            $currentStatus = OrderStatusEnum::tryFrom($order->status_id);
            if ($currentStatus && ! $currentStatus->isCancellable($order->order_type_id)) {
                throw new Exception(__('order.cannot_cancel_after_payment'));
            }

            if ($order->invoice_id) {
                $cancelledStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::CANCELLED->value);
                if ($cancelledStatusId) {
                    $this->invoiceRepository->update($order->invoice_id, [
                        'invoice_status_id' => $cancelledStatusId,
                    ]);
                }
            }

            match ($order->order_type_id) {
                StaticOrderTypeEnum::PURCHASE->value => $this->handleCancelPurchaseOrder($order),
                StaticOrderTypeEnum::ADD_DEVICE->value => $this->handleCancelAddDeviceOrder($order),
                default => null,
            };

            $this->repository->update($order->id, [
                'status_id'   => OrderStatusEnum::CANCELLED->value,
                'cancel_note' => $cancelNote,
            ]);

            return $order->fresh([
                'status',
                'invoice.status',
                'customerDevice',
                'customerDevices',
            ]);
        });
    }

    private function handleCancelPurchaseOrder(Order $order): void
    {
        $order->loadMissing('customerDevices.device');
        foreach ($order->customerDevices as $customerDevice) {
            if ($customerDevice->device && $customerDevice->device->status === DeviceStatusEnum::RESERVED->value) {
                $this->deviceRepository->update($customerDevice->device_id, [
                    'status' => DeviceStatusEnum::AVAILABLE->value,
                ]);
            }
        }

        $order->customerDevices()->delete();
    }

    private function handleCancelAddDeviceOrder(Order $order): void
    {
        if ($order->customer_device_id) {
            $customerDeviceId = $order->customer_device_id;
            $order->update(['customer_device_id' => null]);
            $this->customerDeviceRepository->deleteById($customerDeviceId);
        }
    }
}
