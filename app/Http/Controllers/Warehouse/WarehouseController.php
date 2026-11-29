<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Controllers\Controller;
use App\Http\Requests\Warehouse\StoreWarehouseRequest;
use App\Http\Requests\Warehouse\UpdateWarehouseRequest;
use App\Http\Resources\Warehouse\WarehouseDetailsResource;
use App\Http\Resources\Warehouse\WarehouseDeviceResource;
use App\Http\Resources\Warehouse\WarehouseResource;
use App\Models\Device\Device;
use App\Models\Warehouse\Warehouse;
use App\Services\Warehouse\WarehouseService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct(
        protected WarehouseService $warehouseService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(
            array_merge(Warehouse::filterKeys(), ['with_area'])
        );

        $with = $request->boolean('with_area') ? ['area'] : [];

        $warehouses = $this->warehouseService->paginateFiltered(
            $filters,
            $with,
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            WarehouseResource::collection($warehouses),
            Warehouse::getAvailableFilters(),
            __('warehouse.fetched_successfully')
        );
    }

    public function store(StoreWarehouseRequest $request): JsonResponse
    {
        $warehouse = $this->warehouseService->create($request->validated());

        return $this->successResponse(
            WarehouseResource::make($warehouse),
            __('warehouse.created_successfully'),
            201
        );
    }

    public function show(int $id): JsonResponse
    {
        try {
            $warehouse = $this->warehouseService->findDetailsById($id);

            return $this->successResponse(
                WarehouseDetailsResource::make($warehouse),
                __('warehouse.details_fetched')
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 404
            );
        }
    }

    public function devices(Request $request, int $id): JsonResponse
    {
        try {
            $filters = $request->only(Device::filterKeys());
            $devices = $this->warehouseService->getDevices(
                $id,
                $filters,
                $request->integer('per_page', 15)
            );

            return $this->sendResponseWithPaginate(
                WarehouseDeviceResource::collection($devices),
                Device::getAvailableFilters(),
                __('warehouse.devices_fetched')
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 404
            );
        }
    }

    public function update(UpdateWarehouseRequest $request, int $id): JsonResponse
    {
        try {
            $this->warehouseService->update($id, $request->validated());
            $warehouse = $this->warehouseService->findById($id);

            return $this->successResponse(
                WarehouseResource::make($warehouse),
                __('warehouse.updated_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400
            );
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->warehouseService->delete($id);

            return $this->successResponse(
                null,
                __('warehouse.deleted_successfully')
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                is_int($e->getCode()) && $e->getCode() >= 400 && $e->getCode() < 600 ? $e->getCode() : 400
            );
        }
    }
}
