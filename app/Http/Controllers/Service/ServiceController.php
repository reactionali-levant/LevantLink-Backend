<?php

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceRequest;
use App\Http\Requests\Service\UpdateServiceRequest;
use App\Http\Resources\Service\ServiceDetailResource;
use App\Http\Resources\Service\ServiceResource;
use App\Models\Service\Service;
use App\Services\Service\ServiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function __construct(protected ServiceService $serviceService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(
            array_merge(Service::filterKeys(), ['with_customers_count'])
        );


        $services = $this->serviceService->paginateFiltered(
            $filters,
            [],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            ServiceResource::collection($services),
            Service::getAvailableFilters(),
            __('service.fetched_successfully')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $service = $this->serviceService->findById($id);

        if (! $service) {
            return $this->errorResponse(__('service.not_found'), 404);
        }

        return $this->successResponse(
            ServiceDetailResource::make($service),
            __('service.details_fetched')
        );
    }

    public function store(StoreServiceRequest $request): JsonResponse
    {
        $service = $this->serviceService->create($request->validated());

        return $this->successResponse(
            ServiceResource::make($service),
            __('service.created_successfully'),
            201
        );
    }

    public function update(UpdateServiceRequest $request, int $id): JsonResponse
    {
        $service = $this->serviceService->findById($id);

        if (! $service) {
            return $this->errorResponse(__('service.not_found'), 404);
        }

        $this->serviceService->update($id, $request->validated());

        $service->refresh();

        return $this->successResponse(
            ServiceResource::make($service),
            __('service.updated_successfully')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $service = $this->serviceService->findById($id);

        if (! $service) {
            return $this->errorResponse(__('service.not_found'), 404);
        }

        $this->serviceService->delete($id);

        return $this->successResponse(
            null,
            __('service.deleted_successfully')
        );
    }
}
