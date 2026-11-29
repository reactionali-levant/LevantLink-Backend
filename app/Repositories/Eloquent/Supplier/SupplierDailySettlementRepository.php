<?php

namespace App\Repositories\Eloquent\Supplier;

use App\Models\Supplier\SupplierDailySettlement;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Supplier\SupplierDailySettlementInterface;

class SupplierDailySettlementRepository extends BaseRepository implements SupplierDailySettlementInterface
{
    public function __construct(SupplierDailySettlement $model)
    {
        $this->setModel($model);
    }
}
