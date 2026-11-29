<?php

namespace App\Http\Controllers\Department;

use App\Http\Controllers\Controller;
use App\Http\Requests\Department\StoreDepartmentRequest;
use App\Http\Requests\Department\UpdateDepartmentRequest;
use App\Http\Resources\Department\DepartmentResource;
use App\Models\Department\Department;
use App\Services\Department\DepartmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function __construct(protected DepartmentService $departmentService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Department::filterKeys(),
            ['search', 'with_manager']
        ));

        $departments = $this->departmentService->paginateFiltered(
            $filters,
            ['manager'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            DepartmentResource::collection($departments),
            Department::getAvailableFilters(),
            __('department.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $department = $this->departmentService->findById($id);

        if (! $department) {
            return $this->errorResponse(__('department.not_found'), 404);
        }

        $department->load('manager');

        return $this->successResponse(
            DepartmentResource::make($department),
            __('department.details_fetched')
        );
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $department = $this->departmentService->create($request->validated());

        return $this->successResponse(DepartmentResource::make($department), __('department.created_successfully'), 201);
    }

    public function update(UpdateDepartmentRequest $request, int $id): JsonResponse
    {
        $department = $this->departmentService->findById($id);
        if (! $department) {
            return $this->errorResponse(__('department.not_found'), 404);
        }
        $this->departmentService->update($id, $request->validated());

        $department->refresh();

        return $this->successResponse(DepartmentResource::make($department), __('department.updated_successfully'));
    }

    public function destroy(int $id): JsonResponse
    {
        $department = $this->departmentService->findById($id);

        if (! $department) {
            return $this->errorResponse(__('department.not_found'), 404);
        }

        $this->departmentService->deleteById($id);

        return $this->successResponse(null, __('department.deleted_successfully'));
    }
}
