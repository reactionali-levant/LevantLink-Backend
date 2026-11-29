<?php

namespace App\Services\Order\Actions;

use App\Enums\OrderStatusEnum;
use App\Enums\OrderUpdateTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Order\OrderUpdateInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Order\OrderInvoicing;
use BackedEnum;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateChangeSubscriptionOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly OrderUpdateInterface $orderUpdateRepository,
        private readonly ServiceInterface $serviceRepository,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            /** @var DeviceAccount $account */
            $account = DeviceAccount::with(['baseSubscription.subscription', 'customer'])
                ->findOrFail($data['device_account_id']);

            $oldSubscription = $account->baseSubscription?->subscription;
            if (! $oldSubscription) {
                throw new Exception(__('order.account_has_no_base_subscription'));
            }

            $newSubscription = $this->serviceRepository->findById($data['subscription_id']);
            if (! $newSubscription) {
                throw new Exception(__('order.subscription_service_not_found'));
            }

            $rawType = $newSubscription->type instanceof BackedEnum
                ? $newSubscription->type->value
                : (string) $newSubscription->type;

            if (strtolower(trim($rawType)) !== ServiceTypeEnum::SUBSCRIPTION->value) {
                throw new Exception(__('order.service_must_be_subscription'));
            }

            $directChange = filter_var($data['direct_change'], FILTER_VALIDATE_BOOLEAN);
            $changeFee = (float) ($newSubscription->change_fee ?? 0);
            $daysDifference = $this->orderInvoicing->remainingDaysUntilExpiry($account);
            $items = [
                [
                    'service_id' => $newSubscription->id,
                    'quantity'   => 1,
                    'price'      => $changeFee,
                ],
            ];

            if ($directChange) {
                $daysDifferenceService = $this->serviceRepository->findById(StaticSystemServiceEnum::DAYS_DIFFERENCE->value);
                if (! $daysDifferenceService) {
                    throw new Exception(__('order.days_difference_service_not_found'));
                }

                $oldPrice = (float) $oldSubscription->price;
                $newPrice = (float) $newSubscription->price;
                $daysDifferencePrice = $newPrice > $oldPrice
                    ? round(($newPrice - $oldPrice) / 30 * $daysDifference, 2)
                    : 0.0;

                $items[] = [
                    'service_id' => $daysDifferenceService->id,
                    'quantity'   => $daysDifference,
                    'price'      => $daysDifferencePrice,
                ];
            }

            $total = array_sum(array_column($items, 'price'));
            $customerId = (int) $account->customer_id;

            $invoice = $this->orderInvoicing->createPendingOrderInvoice(
                customerId: $customerId,
                totalAmount: $total,
                classificationId: $account->customer?->classification_id,
                deviceAccountId: $account->id,
                dueAt: now()->format('Y-m-d')
            );

            foreach ($items as $item) {
                $this->invoiceItemRepository->create([
                    'invoice_id'      => $invoice->id,
                    'service_id'      => $item['service_id'],
                    'device_model_id' => null,
                    'quantity'        => $item['quantity'],
                    'price'           => $item['price'],
                ]);
            }

            $order = $this->repository->create([
                'customer_id'        => $customerId,
                'order_type_id'      => StaticOrderTypeEnum::CHANGE_SUBSCRIPTION->value,
                'status_id'          => OrderStatusEnum::PENDING->value,
                'invoice_id'         => $invoice->id,
                'account_id'         => $account->id,
                'customer_device_id' => $account->customer_device_id,
            ]);

            $this->orderUpdateRepository->create([
                'order_id'        => $order->id,
                'old_service_id'  => $oldSubscription->id,
                'new_service_id'  => $newSubscription->id,
                'days_difference' => $directChange ? $daysDifference : 0,
                'type'            => $directChange
                    ? OrderUpdateTypeEnum::DIRECT->value
                    : OrderUpdateTypeEnum::SCHEDULED->value,
            ]);

            return $order->load([
                'customer',
                'account.baseSubscription.subscription',
                'orderType',
                'status',
                'invoice.items.service',
                'orderUpdates.oldService',
                'orderUpdates.newService',
            ]);
        });
    }
}
