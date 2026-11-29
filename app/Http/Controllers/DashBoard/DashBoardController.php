<?php

namespace App\Http\Controllers\DashBoard;

use App\Http\Controllers\Controller;
use App\Http\Resources\Warehouse\WarehouseDevicesCountResource;
use App\Models\Warehouse\Warehouse;
use App\Services\DashBoard\DashBoardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashBoardController extends Controller
{
    public function __construct(protected DashBoardService $dashboardService) {}

    public function stats(): JsonResponse
    {
        $data = $this->dashboardService->getOperationalStats();

        return $this->successResponse(
            $data,
            __('dashboard.stats_fetched_successfully'),
        );
    }

    public function getDevicesCountPerWarehouse(Request $request): JsonResponse
    {
        $filters = $request->only(['area_id']);

        $warehouses = $this->dashboardService->getDevicesCountPerWarehouse($filters);

        return $this->successResponse(
            WarehouseDevicesCountResource::collection($warehouses),
            __('dashboard.warehouses_devices_count_retrieved_successfully'),
        );
    }
}
