<?php

namespace App\Repositories\Interfaces\Supplier;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;

interface SupplierBillAuditLogInterface extends BaseInterface
{
    public function getByBillId(int $billId): Collection;
}
