<?php

namespace App\Services\Order\Actions;

use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Order\Order;
use App\Repositories\Eloquent\Device\DeviceModelRepository;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Order\OrderPurchaseInterface;
use App\Services\Order\OrderInvoicing;
use App\Services\Order\OrderLookup;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreatePurchaseOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly OrderPurchaseInterface $orderPurchaseRepository,
        private readonly DeviceModelRepository $deviceModelRepository,
        private readonly OrderLookup $orderLookup,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $customer = $this->orderLookup->findCustomerOrFail($data['customer_id'], $data['classification_id'] ?? null);
            $totalAmount = 0;
            $preparedItems = [];

            foreach ($data['purchases'] as $item) {
                $deviceModel = $this->deviceModelRepository->findById($item['device_model_id']);

                if (! $deviceModel) {
                    throw new Exception(__('order.device_model_not_found'));
                }

                $quantity = (int) $item['quantity'];
                $price = (float) ($deviceModel->price ?? 0);
                $totalAmount += $price * $quantity;

                $preparedItems[] = [
                    'deviceModel' => $deviceModel,
                    'quantity'    => $quantity,
                    'price'       => $price,
                ];
            }

            $classificationId = $customer->classification_id;

            $invoice = $this->orderInvoicing->createPendingOrderInvoice(
                customerId: $customer->id,
                totalAmount: $totalAmount,
                classificationId: $classificationId,
                dueAt: now()->format('Y-m-d'),
            );

            $order = $this->repository->create([
                'customer_id'   => $customer->id,
                'warehouse_id'  => $data['warehouse_id'],
                'order_type_id' => StaticOrderTypeEnum::PURCHASE->value,
                'status_id'     => OrderStatusEnum::PENDING->value,
                'invoice_id'    => $invoice->id,
            ]);

            foreach ($preparedItems as $prep) {
                $deviceModelId = $prep['deviceModel']->id;
                $quantity = $prep['quantity'];
                $price = $prep['price'];

                $this->invoiceItemRepository->create([
                    'invoice_id'      => $invoice->id,
                    'device_model_id' => $deviceModelId,
                    'service_id'      => null,
                    'quantity'        => $quantity,
                    'price'           => $price,
                    'total'           => $price * $quantity,
                ]);

                $this->orderPurchaseRepository->create([
                    'order_id'        => $order->id,
                    'device_model_id' => $deviceModelId,
                    'quantity'        => $quantity,
                ]);
            }

            return $order->fresh([
                'orderPurchases.deviceModel',
                'customer',
                'status',
                'invoice.items.deviceModel',
                'customerDevices.deviceModel',
            ]);
        });
    }
}
