<?php

namespace App\Repositories\Interfaces\Warehouse;

use App\Models\Warehouse\Warehouse;
use App\Repositories\Interfaces\BaseInterface;

interface WarehouseInterface extends BaseInterface
{
    public function all(): \Illuminate\Database\Eloquent\Collection|array;
}
