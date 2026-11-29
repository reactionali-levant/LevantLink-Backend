<?php

namespace App\Services\Warehouse;

use App\Enums\DeviceStatusEnum;
use App\Models\Warehouse\Warehouse;
use App\Repositories\Interfaces\Warehouse\WarehouseInterface;
use App\Services\BaseService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/**
 * @property WarehouseInterface $repository
 */
class WarehouseService extends BaseService
{
    public function __construct(
        protected WarehouseInterface $warehouseInterface
    ) {
        $this->setRepository($this->warehouseInterface);
    }

    public function getAll()
    {
        return $this->warehouseInterface->all();
    }

    public function findById(string|int $modelId, array $columns = ['*'], array $relations = [], array $appends = []): ?Model
    {
        $warehouse = $this->warehouseInterface->findById($modelId, $columns, $relations, $appends);
        if (! $warehouse) {
            throw new Exception(__('warehouse.not_found'), 404);
        }

        return $warehouse;
    }

    public function findDetailsById(int $id): Warehouse
    {
        $warehouse = Warehouse::query()
            ->with('area')
            ->withCount([
                'devices', 
                'devices as devices_sold' => fn($q) => $q->where('status', DeviceStatusEnum::SOLD->value),
                'devices as devices_available' => fn($q) => $q->where('status', DeviceStatusEnum::AVAILABLE->value),
                'devices as devices_reserved' => fn($q) => $q->where('status', DeviceStatusEnum::RESERVED->value), 
            ])
            ->find($id);

        if (! $warehouse) {
            throw new Exception(__('warehouse.not_found'), 404);
        }

        return $warehouse;
    }

    public function getDevices(int $warehouseId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $warehouse = $this->findById($warehouseId);

        return $warehouse->devices()
            ->with('deviceModel')
            ->filter($filters)
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): ?Model
    {
        return $this->warehouseInterface->create($data);
    }

    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool
    {
        $warehouse = $this->findById($modelId);

        return $this->warehouseInterface->update($modelId, $payload, $attribute, $options);
    }

    public function delete(string|int $id): bool
    {
        $warehouse = $this->findById($id);

        if ($warehouse->orders()->exists()) {
            throw new Exception(__('warehouse.cannot_delete_has_orders'), 400);
        }

        return $this->deleteById($id);
    }
}
