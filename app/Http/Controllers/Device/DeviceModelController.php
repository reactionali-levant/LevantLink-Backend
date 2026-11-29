<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDeviceModelRequest;
use App\Http\Requests\Device\UpdateDeviceModelRequest;
use App\Http\Resources\Device\DeviceModelResource;
use App\Models\Device\DeviceModel; 
use App\Services\Device\DeviceModelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceModelController extends Controller
{
    public function __construct(protected DeviceModelService $deviceModelService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(DeviceModel::filterKeys());

        $deviceModels = $this->deviceModelService->paginateFiltered(
            $filters,
            ['deviceType'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            DeviceModelResource::collection($deviceModels),
            DeviceModel::getAvailableFilters(),
            __('device_model.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $deviceModel = $this->deviceModelService->findById($id, relations: ['deviceType']);

        if (! $deviceModel) {
            return $this->errorResponse(__('device_model.not_found'), 404);
        }

        return $this->successResponse(
            DeviceModelResource::make($deviceModel),
            __('device_model.details_fetched_successfully')
        );
    }

    public function store(StoreDeviceModelRequest $request): JsonResponse
    {
        $deviceModel = $this->deviceModelService->create($request->validated());
        $deviceModel->load('deviceType');

        return $this->successResponse(
            DeviceModelResource::make($deviceModel),
            __('device_model.created_successfully'),
            201
        );
    }

    public function update(UpdateDeviceModelRequest $request, int $id): JsonResponse
    {
        $deviceModel = $this->deviceModelService->findById($id);

        if (! $deviceModel) {
            return $this->errorResponse(__('device_model.not_found'), 404);
        }

        $this->deviceModelService->update($id, $request->validated());

        $deviceModel->refresh();

        return $this->successResponse(
            DeviceModelResource::make($deviceModel),
            __('device_model.updated_successfully')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $deviceModel = $this->deviceModelService->findById($id);

        if (! $deviceModel) {
            return $this->errorResponse(__('device_model.not_found'), 404);
        }

        $this->deviceModelService->deleteById($id);

        return $this->successResponse(null, __('device_model.deleted_successfully'));
    }
}