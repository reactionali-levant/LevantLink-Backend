<?php

namespace App\Services\Order;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceStatus;
use App\Models\Invoice\InvoiceType;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use Exception;

final class OrderInvoicing
{
    public function __construct(
        private readonly InvoiceInterface $invoiceRepository,
    ) {}

    public function getInvoiceStatusIdByName(mixed $statusName): ?int
    {
        if ($statusName instanceof InvoiceStatusEnum) {
            return $statusName->id();
        }

        if (is_numeric($statusName)) {
            return (int) $statusName;
        }

        if (is_string($statusName)) {
            $case = InvoiceStatusEnum::tryFrom(strtolower(trim($statusName)));
            if ($case) {
                return $case->id();
            }

            $id = InvoiceStatus::where('name', $statusName)->value('id');
            return $id !== null ? (int) $id : null;
        }

        return null;
    }

    public function getInvoiceTypeIdByName(string $typeName): ?int
    {
        $id = InvoiceType::where('name', $typeName)->value('id')
            ?? InvoiceTypeEnum::tryFrom($typeName)?->value;

        return $id !== null ? (int) $id : null;
    }

    public function createPendingOrderInvoice(
        int $customerId,
        float $totalAmount,
        ?int $classificationId = null,
        float $discount = 0,
        ?int $deviceAccountId = null,
        $dueAt = null,
    ): Invoice {
        $invoiceTypeId = $this->getInvoiceTypeIdByName(InvoiceTypeEnum::ORDER_INVOICE->value);

        $statusEnum = InvoiceStatusEnum::OVERDUE;
        if ($dueAt) {
            if ($dueAt <= now()->addDays(3)->format('Y-m-d')) {
                $statusEnum = InvoiceStatusEnum::DUE;
            } elseif ($dueAt > today()->addDays(3)->format('Y-m-d')) {
                $statusEnum = InvoiceStatusEnum::PENDING;
            }
        }

        $statusId = $statusEnum->id();

        if (! $invoiceTypeId || ! $statusId) {
            throw new Exception(__('order.invoice_setup_incomplete'));
        }


        $invoice = $this->invoiceRepository->create([
            'customer_id'       => $customerId,
            'classification_id' => $classificationId,
            'invoice_type_id'   => $invoiceTypeId,
            'invoice_status_id' => $statusId,
            'total'             => $totalAmount,
            'real_total'        => null,
            'device_account_id' => $deviceAccountId,
            'due_at'            => $dueAt ?? now()->toDateString(),
            'discount'          => $discount,
        ]);

        if (! $invoice) {
            throw new Exception(__('order.failed_create_invoice'));
        }

        return $invoice;
    }

    public function remainingDaysUntilExpiry(DeviceAccount $account): int
    {
        if (! $account->expiry) {
            return 0;
        }

        $days = (int) now()->startOfDay()->diffInDays($account->expiry->copy()->startOfDay(), false);

        return max(0, $days);
    }
}
