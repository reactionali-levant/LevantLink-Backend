<?php

namespace App\Http\Controllers\Region;

use App\Http\Controllers\Controller;
use App\Http\Requests\Region\StoreAreaRequest;
use App\Http\Requests\Region\UpdateAreaRequest;
use App\Http\Resources\Region\AreaResource;
use App\Models\Region\Area;
use App\Services\Region\AreaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AreaController extends Controller
{
    public function __construct(
        protected AreaService $areaService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->all();

        $with = $request->boolean('with_city') ? ['city'] : [];

        DB::listen(function ($query) {
            logger($query->sql);
            logger($query->bindings);
        });

        $areas = $this->areaService->paginateFiltered(
            $filters,
            $with,
            '*',
            $request->integer('per_page', 50)
        );

        return $this->sendResponseWithPaginate(
            AreaResource::collection($areas),
            Area::getAvailableFilters(),
            __('region.areas_fetched')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $area = $this->areaService->findById($id);

        if (! $area) {
            return $this->errorResponse(
                __('region.area_not_found'),
                404
            );
        }

        if ($request->boolean('with_city')) {
            $area->load('city');
        }

        return $this->successResponse(
            AreaResource::make($area),
            __('region.area_details')
        );
    }

    public function store(StoreAreaRequest $request): JsonResponse
    {
        $area = $this->areaService->create(
            $request->validated()
        );

        return $this->successResponse(
            AreaResource::make($area),
            __('region.area_created'),
            201
        );
    }

    public function update(
        UpdateAreaRequest $request,
        int $id
    ): JsonResponse {
        $area = $this->areaService->findById($id);

        if (! $area) {
            return $this->errorResponse(
                __('region.area_not_found'),
                404
            );
        }

        $this->areaService->update(
            $id,
            $request->validated()
        );

        $area->refresh();

        return $this->successResponse(
            AreaResource::make($area),
            __('region.area_updated')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $area = $this->areaService->findById($id);

        if (! $area) {
            return $this->errorResponse(
                __('region.area_not_found'),
                404
            );
        }

        $this->areaService->deleteById($id);

        return $this->successResponse(
            null,
            __('region.area_deleted')
        );
    }
}
