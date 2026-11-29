<?php

namespace App\Repositories\Eloquent\Supplier;

use App\Models\Supplier\SupplierBillAuditLog;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Supplier\SupplierBillAuditLogInterface;
use Illuminate\Database\Eloquent\Collection;

class SupplierBillAuditLogRepository extends BaseRepository implements SupplierBillAuditLogInterface
{
    public function __construct(SupplierBillAuditLog $model)
    {
        $this->setModel($model);
    }

    public function getByBillId(int $billId): Collection
    {
        return $this->model
            ->where('supplier_bill_id', $billId)
            ->with(['user']) 
            ->latest('timestamp')
            ->get();
    }
}
