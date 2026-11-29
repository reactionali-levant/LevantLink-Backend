<?php

namespace App\Repositories\Eloquent\Warehouse;

use App\Models\Warehouse\Warehouse;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Warehouse\WarehouseInterface;

class WarehouseRepository extends BaseRepository implements WarehouseInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(Warehouse $warehouse)
    {
        $this->setModel($warehouse);
    }

    public function all(): \Illuminate\Database\Eloquent\Collection|array
    {
        return $this->model
            ->with('area')
            ->filter(request()->all())
            ->get();
    }
}
