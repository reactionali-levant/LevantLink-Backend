<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDeviceRequest;
use App\Http\Requests\Device\UpdateDeviceRequest;
use App\Http\Requests\Device\StoreBulkDeviceRequest;
use App\Http\Resources\Device\DeviceResource;
use App\Models\Device\Device;
use App\Services\Device\DeviceService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeviceController extends Controller
{
    public function __construct(protected DeviceService $deviceService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->query();

        $devices = $this->deviceService->paginateFiltered(
            $filters,
            ['deviceModel', 'warehouse'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            DeviceResource::collection($devices),
            Device::getAvailableFilters(),
            __('device.fetched_successfully')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $relations = [
            'deviceModel.deviceType',
            'warehouse',
            'createdBy',
            'deviceAccounts.customerDevice.customer',
            'customerDevices',
        ];

        $device = $this->deviceService->findById($id, relations: $relations);

        if (! $device) {
            return $this->errorResponse(__('device.not_found'), 404);
        }

        return $this->successResponse(
            DeviceResource::make($device),
            __('device.details_fetched_successfully')
        );
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $data = array_merge($request->validated(), [
            'created_by_id' => Auth::id(),
        ]);

        $device = $this->deviceService->create($data);

        return $this->successResponse(DeviceResource::make($device), __('device.created_successfully'), 201);
    }

    public function update(UpdateDeviceRequest $request, int $id): JsonResponse
    {
        $device = $this->deviceService->findById($id);

        if (! $device) {
            return $this->errorResponse(__('device.not_found'), 404);
        }

        $this->deviceService->update($id, $request->validated());

        $device->refresh();

        return $this->successResponse(DeviceResource::make($device), __('device.updated_successfully'));
    }
    public function storeBulk(StoreBulkDeviceRequest $request): JsonResponse
    {
        $devices = $this->deviceService->createBulk(
            $request->validated('devices'),
            Auth::id()
        );

        return $this->successResponse(
            DeviceResource::collection($devices),
            __('device.created_successfully'),
            201
        );
    }
    public function destroy(int $id): JsonResponse
    {
        $device = $this->deviceService->findById($id);

        if (! $device) {
            return $this->errorResponse(__('device.not_found'), 404);
        }

        try {
            $this->deviceService->deleteById($id);
            return $this->successResponse(null, __('device.deleted_successfully'));
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return $this->errorResponse(__('device.cannot_delete_has_dependencies'), 422);
            }

            throw $e;
        }
    }
}
