<?php

namespace App\Services\Order\Actions;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Device\DeviceAccountService;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Order\OrderInvoicing;
use Exception;
use Illuminate\Support\Facades\DB;

final class ActivateCustomerDevice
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
            $customerDevice = $this->customerDeviceRepository->findById(
                $data['customer_device_id'],
                relations: ['account']
            );

            if ($customerDevice->account) {
                throw new Exception(__('order.device_already_has_pending_order'));
            }

            if (! $customerDevice) {
                throw new Exception(__('order.customer_device_not_found'));
            }

            if ($customerDevice->account) {
                throw new Exception(__('order.device_already_have_order'));
            }

            $customerId = $customerDevice->customer_id;
            $subscriptionService = $this->serviceRepository->findById($data['subscription_id']);
            $activationService   = $this->serviceRepository->findById(StaticSystemServiceEnum::ACTIVATE_DEVICE->value);

            if (! $subscriptionService) {
                throw new Exception(__('order.subscription_service_not_found'));
            }

            if (! $activationService) {
                throw new Exception(__('order.activation_service_not_found'));
            }

            $registrationPrice = (float) $activationService->price ?? 0;

            $deviceAccount = DeviceAccount::create([
                'customer_id'        => $customerId,
                'customer_device_id' => $customerDevice->id,
                'alameen_code'       => $data['alameen_code'],
                'status'             => DeviceAccountsStatusEnum::PENDING->value,
                'expiry'             => now()->addMonth()->toDateString(),
                'join_date'          => now()->toDateString(),
            ]);

            DeviceAccountService::create([
                'device_account_id' => $deviceAccount->id,
                'subscription_id'   => $subscriptionService->id,
                'is_base_service'   => true
            ]);

            $invoice = $this->orderInvoicing->createPendingOrderInvoice(
                customerId: $customerId,
                totalAmount: (float) $registrationPrice,
                deviceAccountId: $deviceAccount->id,
                dueAt: now()->format('Y-m-d')
            );

            $this->invoiceItemRepository->create([
                'invoice_id'      => $invoice->id,
                'device_model_id' => null,
                'service_id'      => $activationService->id,
                'quantity'        => 1,
                'price'           => $registrationPrice,
            ]);

            $order = $this->repository->create([
                'customer_id'        => $customerId,
                'order_type_id'      => StaticOrderTypeEnum::ACTIVATION->value,
                'status_id'          => OrderStatusEnum::PENDING->value,
                'invoice_id'         => $invoice->id,
                'account_id'         => $deviceAccount->id,
                'customer_device_id' => $customerDevice->id,
            ]);

            return $order->load([
                'status',
                'customer',
                'customerDevice.deviceModel',
                'account.deviceAccountServices.subscription',
                'invoice',
            ]);
        });
    }
}
