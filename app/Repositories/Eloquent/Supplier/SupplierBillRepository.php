<?php

namespace App\Repositories\Eloquent\Supplier;

use App\Models\Supplier\SupplierBill;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Supplier\SupplierBillInterface;

class SupplierBillRepository extends BaseRepository implements SupplierBillInterface
{
    public function __construct(SupplierBill $model)
    {
        $this->setModel($model);
    }
}
