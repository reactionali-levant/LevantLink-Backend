<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierBillRequest;
use App\Http\Requests\Supplier\UpdateSupplierBillRequest;
use App\Http\Resources\Supplier\SupplierBillResource;
use App\Services\Supplier\SupplierBillAuditLogService;
use Illuminate\Http\Request;

class SupplierBillController extends Controller
{

    public function __construct(protected SupplierBillAuditLogService $billService) {}

    public function index(Request $request)
    {
        $filters = $request->all();
        $perPage = (int) $request->get('per_page', 15);

        $bills = $this->billService->paginateFiltered(
            $filters,
            ['supplier'],
            '*',
            $perPage
        );

        return $this->sendResponseWithPaginate(
            SupplierBillResource::collection($bills),
            $filters,
            __('supplier.fetched_successfully')
        );
    }

    public function store(StoreSupplierBillRequest $request)
    {
        $bill = $this->billService->storeBill($request->validated());

        return $this->successResponse(
            new SupplierBillResource($bill->load('supplier')),
            __('supplier.created_successfully'),
            201
        );
    }

    public function show(int $id)
    {
        $bill = $this->billService->findById($id, relations: ['supplier']);

        if (!$bill) {
            return $this->errorResponse(
                __('supplier.not_found'),
                404
            );
        }

        return $this->successResponse(
            new SupplierBillResource($bill),
            __('supplier.fetch_single_success')
        );
    }

    public function update(UpdateSupplierBillRequest $request, int $id)
    {
        $validated = $request->validated();
        $reason = $validated['reason'] ?? null;
        unset($validated['reason']);

        $bill = $this->billService->updateBill($id, $validated, $reason);

        if (!$bill) {
            return $this->errorResponse(
                __('supplier.update_failed'),
                404
            );
        }

        return $this->successResponse(
            new SupplierBillResource($bill),
            __('supplier.updated_successfully')
        );
    }

    public function rollback(Request $request, int $id)
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $bill = $this->billService->rollbackBill($id, $request->string('reason'));

        if (!$bill) {
            return $this->errorResponse(
                __('supplier.rollback_failed'),
                404
            );
        }

        return $this->successResponse(
            new SupplierBillResource($bill),
            __('supplier.rollback_successfully')
        );
    }

    public function destroy(Request $request, int $id)
    {
        $reason = $request->input('reason', __('supplier.default_delete_reason'));
        $deleted = $this->billService->softDeleteBill($id, $reason);

        if (!$deleted) {
            return $this->errorResponse(
                __('supplier.delete_failed'),
                404
            );
        }

        return $this->successResponse(
            null,
            __('supplier.deleted_successfully')
        );
    }
}
