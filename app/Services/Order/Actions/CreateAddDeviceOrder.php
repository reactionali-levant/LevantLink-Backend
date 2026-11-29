<?php

namespace App\Services\Order\Actions;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Device\Device;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Order\OrderInvoicing;
use App\Services\Order\OrderLookup;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateAddDeviceOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly CustomerDeviceInterface $customerDeviceRepository,
        private readonly ServiceInterface $serviceRepository,
        private readonly OrderLookup $orderLookup,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $customer = $this->orderLookup->findCustomerOrFail($data['customer_id'], $data['classification_id'] ?? null);
            $deviceModelId = $data['device_model_id'];
            $serialNumber  = $data['serial_number'];

            $service = $this->serviceRepository->findById(StaticSystemServiceEnum::ADD_OLD_DEVICE->value);
            if (! $service) {
                throw new Exception(__('order.add_device_service_not_found'));
            }

            $existingDevice = Device::where('serial_number', $serialNumber)
                ->where('device_model_id', $deviceModelId)
                ->first();

            $customerDevice = $this->customerDeviceRepository->create([
                'customer_id'     => $customer->id,
                'device_model_id' => $deviceModelId,
                'serial_number'   => $serialNumber,
                'device_id'       => $existingDevice?->id,
                'status'          => CustomerDeviceStatusEnum::PENDING->value,
            ]);

            $classificationId = $customer->classification_id;

            $servicePrice = (float)$service->price ?? 0;

            $invoice = $this->orderInvoicing->createPendingOrderInvoice(
                $customer->id,
                $servicePrice,
                classificationId: $classificationId,

                dueAt: now()->format('Y-m-d'),
            );

            $this->invoiceItemRepository->create([
                'invoice_id'      => $invoice->id,
                'device_model_id' => null,
                'service_id'      => $service->id,
                'quantity'        => 1,
                'price'           => $servicePrice,
            ]);

            $order = $this->repository->create([
                'customer_id'        => $customer->id,
                'order_type_id'      => StaticOrderTypeEnum::ADD_DEVICE->value,
                'status_id'          => OrderStatusEnum::PENDING->value,
                'invoice_id'         => $invoice->id,
                'customer_device_id' => $customerDevice->id,
                'account_id'         => null,
            ]);

            return $order->load([
                'customer',
                'customerDevice.deviceModel',
                'customerDevice.device',
                'orderType',
                'status',
                'invoice.items.service',
            ]);
        });
    }
}
