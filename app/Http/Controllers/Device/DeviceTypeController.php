<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDeviceTypeRequest;
use App\Http\Requests\Device\UpdateDeviceTypeRequest;
use App\Http\Resources\Device\DeviceTypeResource;
use App\Models\Device\DeviceType;
use App\Services\Device\DeviceTypeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceTypeController extends Controller
{
    public function __construct(protected DeviceTypeService $deviceTypeService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(DeviceType::filterKeys());

        $deviceTypes = $this->deviceTypeService->paginateFiltered(
            $filters,
            [],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            DeviceTypeResource::collection($deviceTypes),
            DeviceType::getAvailableFilters(),
            __('device_type.fetched_successfully')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $relations = $request->boolean('with_models') ? ['deviceModels'] : [];

        $deviceType = $this->deviceTypeService->findById($id, relations: $relations);

        if (! $deviceType) {
            return $this->errorResponse(__('device_type.not_found'), 404);
        }

        return $this->successResponse(
            DeviceTypeResource::make($deviceType),
            __('device_type.details_fetched_successfully')
        );
    }

    public function store(StoreDeviceTypeRequest $request): JsonResponse
    {
        $deviceType = $this->deviceTypeService->create($request->validated());

        return $this->successResponse(
            DeviceTypeResource::make($deviceType),
            __('device_type.created_successfully'),
            201
        );
    }

    public function update(UpdateDeviceTypeRequest $request, int $id): JsonResponse
    {
        $deviceType = $this->deviceTypeService->findById($id);

        if (! $deviceType) {
            return $this->errorResponse(__('device_type.not_found'), 404);
        }

        $this->deviceTypeService->update($id, $request->validated());

        $deviceType->refresh();

        return $this->successResponse(
            DeviceTypeResource::make($deviceType),
            __('device_type.updated_successfully')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $deviceType = $this->deviceTypeService->findById($id);

        if (! $deviceType) {
            return $this->errorResponse(__('device_type.not_found'), 404);
        }

        $this->deviceTypeService->deleteById($id);

        return $this->successResponse(null, __('device_type.deleted_successfully'));
    }
}