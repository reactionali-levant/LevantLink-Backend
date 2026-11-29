<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierDailySettlementRequest;
use App\Http\Resources\Supplier\SupplierDailySettlementResource;
use App\Services\Supplier\SupplierDailySettlementService;
use Illuminate\Http\Request;

class SupplierDailySettlementController extends Controller
{
    public function __construct(protected SupplierDailySettlementService $settlementService) {}
    public function index(Request $request)
    {
        $filters = $request->all();
        $perPage = (int) $request->get('per_page', 15);

        $settlements = $this->settlementService->paginateFiltered(
            $filters,
            ['supplier', 'settledBy'],
            '*',
            $perPage
        );

        return $this->sendResponseWithPaginate(
            SupplierDailySettlementResource::collection($settlements),
            $filters,
            __('supplier.fetched_successfully')
        );
    }

    public function store(StoreSupplierDailySettlementRequest $request)
    {
        $settlement = $this->settlementService->generateSettlement($request->validated());

        return $this->successResponse(
            new SupplierDailySettlementResource($settlement->load(['supplier', 'settledBy'])),
            __('supplier.created_successfully'),
            201
        );
    }

    public function show(int $id)
    {
        $settlement = $this->settlementService->findById($id, relations: ['supplier', 'settledBy']);

        if (!$settlement) {
            return $this->errorResponse(
                __('supplier.not_found'),
                404
            );
        }

        return $this->successResponse(
            new SupplierDailySettlementResource($settlement),
            __('supplier.fetch_single_success')
        );
    }

    public function markAsSettled(int $id)
    {
        $settlement = $this->settlementService->markAsSettled($id);

        if (!$settlement) {
            return $this->errorResponse(
                __('supplier.update_failed'),
                404
            );
        }

        return $this->successResponse(
            new SupplierDailySettlementResource($settlement),
            __('supplier.updated_successfully')
        );
    }
}
