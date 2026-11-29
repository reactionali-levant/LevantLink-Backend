<?php

namespace App\Services\Order\Actions;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Services\Order\OrderInvoicing;
use BackedEnum;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

final class CreateTerminationOrder
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly InvoiceInterface $invoiceRepository,
        private readonly InvoiceItemInterface $invoiceItemRepository,
        private readonly ServiceInterface $serviceRepository,
        private readonly OrderInvoicing $orderInvoicing,
    ) {}

    public function execute(array $data): Order
    {
        return DB::transaction(function () use ($data) {

            /** @var DeviceAccount|null $account */
            $account = DeviceAccount::find($data['account_id']);

            $monthlyInvoiceTypeId = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::MONTHLY_INVOICE->value);
            $orderInvoiceTypeId   = $this->orderInvoicing->getInvoiceTypeIdByName(InvoiceTypeEnum::ORDER_INVOICE->value);

            $pendingStatusId   = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::PENDING->value);
            $cancelledStatusId = $this->orderInvoicing->getInvoiceStatusIdByName(InvoiceStatusEnum::CANCELLED->value);

            if ($monthlyInvoiceTypeId && $pendingStatusId && $cancelledStatusId) {
                Invoice::where('device_account_id', $account->id)
                    ->where('invoice_type_id', $monthlyInvoiceTypeId)
                    ->whereIn('invoice_status_id', [InvoiceStatusEnum::PENDING->id(), InvoiceStatusEnum::DUE->id()])
                    ->where('due_at', '>', Carbon::now()->format('Y-m-d'))
                    ->update([
                        'invoice_status_id' => $cancelledStatusId,
                    ]);
            }

            $terminationService = $this->serviceRepository->findById(StaticSystemServiceEnum::TERMINATION->value);
            if (! $terminationService) {
                throw new Exception(__('order.termination_service_not_found'));
            }

            $rawType = $terminationService->type instanceof BackedEnum
                ? $terminationService->type->value
                : (string) $terminationService->type;

            if (strtolower(trim($rawType)) !== 'system')
                throw new Exception(__('order.invalid_system_service'));

            $price = $terminationService->price;
            $invoice = $this->invoiceRepository->create([
                'customer_id'       => $account->customer_id,
                'device_account_id' => $account->id,
                'invoice_type_id'   => $orderInvoiceTypeId,
                'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
                'total'             => $price ?? 0,
                'due_at'            => now()->toDateString(),
            ]);

            $this->invoiceItemRepository->create([
                'invoice_id'      => $invoice->id,
                'service_id'      => $terminationService->id,
                'quantity'        => 1,
                'price'           => $price,
            ]);

            $order = $this->repository->create([
                'customer_id'        => $account->customer_id,
                'order_type_id'      => StaticOrderTypeEnum::TERMINATION->value,
                'status_id'          => OrderStatusEnum::PENDING->value,
                'invoice_id'         => $invoice->id,
                'account_id'         => $account->id,
                'customer_device_id' => $account->customer_device_id,
            ]);

            return $order->load([
                'customer',
                'account',
                'orderType',
                'status',
                'invoice.items.service',
            ]);
        });
    }
}
