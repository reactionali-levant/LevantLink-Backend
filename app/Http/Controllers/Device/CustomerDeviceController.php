<?php

namespace App\Http\Controllers\Device;

use App\Http\Controllers\Controller;
use App\Http\Resources\Device\CustomerDeviceResource;
use App\Models\Device\CustomerDevice;
use App\Services\Device\CustomerDeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerDeviceController extends Controller
{
    public function __construct(protected CustomerDeviceService $customerDeviceService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();

        $relations = [
            'customer',
            'device.warehouse',
            'deviceModel.deviceType',
            'account',
        ];

        $customerDevices = $this->customerDeviceService->paginateFiltered(
            $filters,
            $relations,
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            CustomerDeviceResource::collection($customerDevices),
            CustomerDevice::getAvailableFilters(),
            __('customer_device.fetched_successfully')
        );
    }

    public function getOldDevicesList(Request $request): JsonResponse
    {
        $oldDevices = $this->customerDeviceService->getOldDevicesList($request->get('per_page', 15));

        return $this->successResponse(
            $oldDevices,
            __('customer_device.old_devices')
        );
    }
}
