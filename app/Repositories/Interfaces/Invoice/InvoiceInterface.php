<?php

namespace App\Repositories\Interfaces\Invoice;

use App\Models\Invoice\Invoice;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface InvoiceInterface extends BaseInterface
{
    public function getByCustomerId(int $customerId): Collection;
    public function getFiltered(array $filters = []): Collection;
    public function findForUpdate(string|int $modelId): ?Invoice;
    public function getAllPaymentWays(array $filters = []): Collection;
    public function getByParentId(int $parentId, array $relations = [], int $perPage = 15): LengthAwarePaginator;
    public function accountHasPendingInvoice(int $accountId): bool;
    public function markOverdueByDueDate(string $today): int;
    public function markDueByDueDate(string $dueBy): int;
    public function getLastUnpaidMonthlyInvoice(int $accountId): ?Invoice;
    public function accountHasMonthlyInvoiceOnDueDate(int $accountId, string $dueAt): bool;
}
