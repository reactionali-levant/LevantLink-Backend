<?php

namespace App\Services\Order\Actions;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceDiscountTypeEnum;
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
use App\Services\Order\OrderInvoicing;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateSuspendOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly ServiceInterface $serviceRepository,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $account = DeviceAccount::findOrFail($data['device_account_id']);

            if ($account->status !== DeviceAccountsStatusEnum::ACTIVE) {
                throw new Exception(__('order.account_must_be_active_to_suspend'));
            }

            $existingSuspendOrder = $this->repository->hasOpenSuspendOrder(
                $account->id,
                $account->customer_device_id
            );

            if ($existingSuspendOrder) {
                throw new Exception(__('order.pending_suspend_order_exists'));
            }

            $pendingOrderStatusId     = OrderStatusEnum::PENDING->value;
            $orderInvoiceTypeId       = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::ORDER_INVOICE->value);

            $customerId = $account->customer_id;
            $suspendedMonthlyPrice = 7;
            $suspendService = $this->serviceRepository->findById(StaticSystemServiceEnum::SUSPEND->value);
            $suspendPrice   = (float) $suspendService?->price;

            $lastMonthlyInvoice = Invoice::where('device_account_id', $account->id)
                ->whereNotIn('invoice_status_id', [InvoiceStatusEnum::OVERDUE->id(), InvoiceStatusEnum::PAID->id(), InvoiceStatusEnum::CANCELLED->id()])
                ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
                ->where('due_at', '>', Carbon::today()->format("Y-m-d"))
                ->latest()
                ->first();

            if ($lastMonthlyInvoice) {
                $discountAmount = max(0, (float) $lastMonthlyInvoice->total - $suspendedMonthlyPrice);
                $lastMonthlyInvoice->update([
                    'discount_type'     => InvoiceDiscountTypeEnum::FIXED_AMOUNT->value,
                    'discount'          => $discountAmount,
                ]);
            }

            $finalTotal    = $suspendPrice;

            $newInvoice = Invoice::create([
                'customer_id'       => $customerId,
                'device_account_id' => $account->id,
                'invoice_type_id'   => $orderInvoiceTypeId,
                'total'             => $finalTotal,
                'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
                'due_at'            => now()->toDateString(),
                'note'              => 'إيقاف مؤقت لزبون',
            ]);

            if ($suspendService) {
                $newInvoice->items()->create([
                    'service_id'      => $suspendService->id,
                    'quantity'        => 1,
                    'price'           => $suspendPrice,
                ]);
            }

            $suspendOrderTypeId = StaticOrderTypeEnum::SUSPEND->value;
            return Order::create([
                'customer_id'        => $customerId,
                'account_id'         => $account->id,
                'customer_device_id' => $account->customer_device_id,
                'invoice_id'         => $newInvoice->id,
                'order_type_id'      => $suspendOrderTypeId,
                'status_id'          => $pendingOrderStatusId,
            ])->load(['customer', 'account', 'invoice']);
        });
    }
}
