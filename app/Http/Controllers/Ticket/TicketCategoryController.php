<?php

namespace App\Http\Controllers\Ticket;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\StoreTicketCategoryRequest;
use App\Http\Requests\Ticket\StoreTicketSubCategoryRequest;
use App\Http\Requests\Ticket\UpdateTicketCategoryRequest;
use App\Http\Requests\Ticket\UpdateTicketSubCategoryRequest;
use App\Http\Resources\Ticket\TicketCategoryResource;
use App\Http\Resources\Ticket\TicketSubCategoryResource;
use App\Models\Ticket\TicketCategory;
use App\Models\Ticket\TicketSubCategory;
use App\Services\Ticket\TicketCategoryService;
use App\Services\Ticket\TicketSubCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketCategoryController extends Controller
{
    public function __construct(
        protected TicketCategoryService $categoryService,
        protected TicketSubCategoryService $subCategoryService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            TicketCategory::filterKeys(),
            ['search', 'name', 'department_id', 'with_department', 'with_sub_categories']
        ));

        if (! isset($filters['with_sub_categories'])) {
            $filters['with_sub_categories'] = true;
        }

        if (! isset($filters['with_department'])) {
            $filters['with_department'] = true;
        }

        $categories = $this->categoryService->paginateFiltered(
            $filters,
            ['department', 'subCategories'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketCategoryResource::collection($categories),
            TicketCategory::getAvailableFilters(),
            __('ticket.categories_fetched')
        );
    }

    public function show(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id, ['*'], ['department', 'subCategories']);

        if (! $category) {
            return $this->errorResponse(__('ticket.category_not_found'), 404);
        }

        return $this->successResponse(
            TicketCategoryResource::make($category),
            __('ticket.category_fetched')
        );
    }

    public function store(StoreTicketCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->create($request->validated());
        $category->load(['department', 'subCategories']);

        return $this->successResponse(
            TicketCategoryResource::make($category),
            __('ticket.category_created'),
            201
        );
    }

    public function update(UpdateTicketCategoryRequest $request, int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (! $category) {
            return $this->errorResponse(__('ticket.category_not_found'), 404);
        }

        $this->categoryService->update($id, $request->validated());
        $category->refresh()->load(['department', 'subCategories']);

        return $this->successResponse(
            TicketCategoryResource::make($category),
            __('ticket.category_updated')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (! $category) {
            return $this->errorResponse(__('ticket.category_not_found'), 404);
        }

        $this->categoryService->deleteById($id);

        return $this->successResponse(null, __('ticket.category_deleted'));
    }

    public function subCategories(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            TicketSubCategory::filterKeys(),
            ['category_id', 'search', 'name']
        ));

        $subCategories = $this->subCategoryService->paginateFiltered(
            $filters,
            ['category'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketSubCategoryResource::collection($subCategories),
            TicketSubCategory::getAvailableFilters(),
            __('ticket.sub_categories_fetched')
        );
    }

    public function showSubCategory(int $id): JsonResponse
    {
        $subCategory = $this->subCategoryService->findById($id, ['*'], ['category']);

        if (! $subCategory) {
            return $this->errorResponse(__('ticket.sub_category_not_found'), 404);
        }

        return $this->successResponse(
            TicketSubCategoryResource::make($subCategory),
            __('ticket.sub_category_fetched')
        );
    }

    public function subCategoriesByCategory(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (! $category) {
            return $this->errorResponse(__('ticket.category_not_found'), 404);
        }

        $subCategories = $this->subCategoryService->getForCategory($id);

        return $this->successResponse(
            TicketSubCategoryResource::collection($subCategories),
            __('ticket.sub_categories_fetched')
        );
    }

    public function storeSubCategory(StoreTicketSubCategoryRequest $request): JsonResponse
    {
        $subCategory = $this->subCategoryService->create($request->validated());
        $subCategory->load('category');

        return $this->successResponse(
            TicketSubCategoryResource::make($subCategory),
            __('ticket.sub_category_created'),
            201
        );
    }

    public function updateSubCategory(UpdateTicketSubCategoryRequest $request, int $id): JsonResponse
    {
        $subCategory = $this->subCategoryService->findById($id);

        if (! $subCategory) {
            return $this->errorResponse(__('ticket.sub_category_not_found'), 404);
        }

        $this->subCategoryService->update($id, $request->validated());
        $subCategory->refresh()->load('category');

        return $this->successResponse(
            TicketSubCategoryResource::make($subCategory),
            __('ticket.sub_category_updated')
        );
    }

    public function destroySubCategory(int $id): JsonResponse
    {
        $subCategory = $this->subCategoryService->findById($id);

        if (! $subCategory) {
            return $this->errorResponse(__('ticket.sub_category_not_found'), 404);
        }

        $this->subCategoryService->deleteById($id);

        return $this->successResponse(null, __('ticket.sub_category_deleted'));
    }
}
