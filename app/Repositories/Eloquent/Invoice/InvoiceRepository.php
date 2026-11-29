<?php

namespace App\Repositories\Eloquent\Invoice;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Invoice\Invoice;
use App\Models\Billing\PaymentWay;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class InvoiceRepository extends BaseRepository implements InvoiceInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(Invoice $invoice)
    {
        $this->setModel($invoice);
    }

    public function getByCustomerId(int $customerId): Collection
    {
        return $this->model->newQuery()
            ->where('customer_id', $customerId)
            ->with(['type', 'status', 'deviceAccount', 'customer'])
            ->get();
    }
    public function accountHasPendingInvoice(int $accountId): bool
    {
        return $this->model
            ->where('device_account_id', $accountId)
            ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
            ->where('invoice_status_id', InvoiceStatusEnum::PENDING->id())
            ->exists();
    }

    public function getFiltered(array $filters = []): Collection
    {
        return $this->model->newQuery()
            ->filter($filters)
            ->with(['type', 'status', 'deviceAccount', 'customer'])
            ->get();
    }

    public function findForUpdate(string|int $modelId): ?Invoice
    {
        return $this->model->newQuery()
            ->lockForUpdate()
            ->find($modelId);
    }

    public function getAllPaymentWays(array $filters = []): Collection
    {
        return PaymentWay::query()
            ->filter($filters)
            ->get();
    }

    public function getByParentId(int $parentId, array $relations = [], int $perPage = 15): LengthAwarePaginator
    {
        $defaultRelations = ['customer', 'status', 'type', 'items'];
        $relations = array_merge($defaultRelations, $relations);

        return $this->model->query()
            ->where('parent_id', $parentId)
            ->with($relations)
            ->latest()
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function markOverdueByDueDate(string $today): int
    {
        return $this->model->newQuery()
            ->whereIn('invoice_status_id', [
                InvoiceStatusEnum::PENDING->id(),
                InvoiceStatusEnum::DUE->id(),
            ])
            ->whereDate('due_at', '<=', $today)
            ->update(['invoice_status_id' => InvoiceStatusEnum::OVERDUE->id()]);
    }

    public function markDueByDueDate(string $dueBy): int
    {
        return $this->model->newQuery()
            ->where('invoice_status_id', InvoiceStatusEnum::PENDING->id())
            ->whereDate('due_at', '<=', $dueBy)
            ->update(['invoice_status_id' => InvoiceStatusEnum::DUE->id()]);
    }

    public function getLastUnpaidMonthlyInvoice(int $accountId): ?Invoice
    {
        return $this->model->newQuery()
            ->where('device_account_id', $accountId)
            ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
            ->whereIn('invoice_status_id', [
                InvoiceStatusEnum::PENDING->id(),
                InvoiceStatusEnum::DUE->id(),
                InvoiceStatusEnum::OVERDUE->id(),
            ])
            ->orderByDesc('due_at')
            ->orderByDesc('id')
            ->first();
    }

    public function accountHasMonthlyInvoiceOnDueDate(int $accountId, string $dueAt): bool
    {
        return $this->model->newQuery()
            ->where('device_account_id', $accountId)
            ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
            ->where('invoice_status_id', '!=', InvoiceStatusEnum::CANCELLED->id())
            ->whereDate('due_at', $dueAt)
            ->exists();
    }
}
