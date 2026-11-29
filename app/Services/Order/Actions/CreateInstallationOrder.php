<?php

namespace App\Services\Order\Actions;

use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Order\OrderInvoicing;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateInstallationOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly CustomerDeviceInterface $customerDeviceRepository,
        private readonly ServiceInterface $serviceRepository,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $customerDevice = $this->customerDeviceRepository->findById($data['customer_device_id']);
            if (! $customerDevice) {
                throw new Exception(__('order.customer_device_not_found'));
            }

            $existingInstallationOrder = $this->repository->findLatestNonCancelledInstallationOrder(
                $customerDevice->id
            );

            if ($existingInstallationOrder) {
                $status = OrderStatusEnum::tryFrom((int) $existingInstallationOrder->status_id);
                $statusLabel = $status
                    ? __('order.status.' . $status->nameEn())
                    : (string) $existingInstallationOrder->status_id;

                throw new Exception(__('order.device_already_has_install_order', [
                    'status' => $statusLabel,
                ]));
            }

            $customerId = $customerDevice->customer_id;

            $installationServiceId = $data['service_id'] ?? StaticSystemServiceEnum::INSTALLATION->value;
            $installationService   = $this->serviceRepository->findById($installationServiceId);

            if (! $installationService) {
                throw new Exception(__('order.installation_service_not_found'));
            }

            $price = (float) ($installationService->price ?? 0);


            $invoice = $this->orderInvoicing->createPendingOrderInvoice(
                customerId: $customerId,
                totalAmount: $price,
                dueAt: now()->format('Y-m-d'),
            );

            $this->invoiceItemRepository->create([
                'invoice_id'      => $invoice->id,
                'device_model_id' => null,
                'service_id'      => $installationService->id,
                'quantity'        => 1,
                'price'           => $price,
            ]);

            $order = $this->repository->create([
                'customer_id'        => $customerId,
                'order_type_id'      => StaticOrderTypeEnum::INSTALLATION->value,
                'status_id'          => OrderStatusEnum::PENDING->value,
                'invoice_id'         => $invoice->id,
                'customer_device_id' => $customerDevice->id,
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
