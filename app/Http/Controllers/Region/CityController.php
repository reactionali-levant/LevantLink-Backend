<?php

namespace App\Http\Controllers\Region;

use App\Http\Controllers\Controller;
use App\Http\Requests\Region\StoreCityRequest;
use App\Http\Requests\Region\UpdateCityRequest;
use App\Http\Resources\Region\CityResource;
use App\Models\Region\City;
use App\Services\Region\CityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CityController extends Controller
{
    public function __construct(protected CityService $cityService) {}

    public function index(Request $request): JsonResponse
    {
        $cities = $this->cityService->paginateFiltered(
            filters: $request->only(['search', 'name', 'code']),
            relations: $request->boolean('with_areas') ? ['areas'] : [],
            perPage: min(100, max(1, $request->integer('per_page', 50))),
        );

        return $this->sendResponseWithPaginate(
            CityResource::collection($cities),
            City::getAvailableFilters(),
            __('region.cities_fetched')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $city = $this->cityService->findById($id);

        if (! $city) {
            return $this->errorResponse(__('region.city_not_found'), 404);
        }

        if ($request->boolean('with_areas')) {
            $city->load('areas');
        }

        return $this->successResponse(CityResource::make($city), __('region.city_details'));
    }

    public function store(StoreCityRequest $request): JsonResponse
    {
        $newCity = $this->cityService->create($request->validated());

        return $this->successResponse(CityResource::make($newCity), __('region.city_created'), 201);
    }

    public function update(UpdateCityRequest $request, int $id): JsonResponse
    {
        $city = $this->cityService->findById($id);

        if (! $city) {
            return $this->errorResponse(__('region.city_not_found'), 404);
        }

        $this->cityService->update($id, $request->validated());

        $city->refresh();

        return $this->successResponse(CityResource::make($city), __('region.city_updated'));
    }

    public function destroy(int $id): JsonResponse
    {
        $city = $this->cityService->findById($id);

        if (! $city) {
            return $this->errorResponse(__('region.city_not_found'), 404);
        }

        $this->cityService->deleteById($id);

        return $this->successResponse(null, __('region.city_deleted'));
    }
}
