<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\StoreSupplierBillFromExtensionRequest;
use App\Http\Resources\Supplier\SupplierBillResource;
use App\Services\Supplier\SupplierBillAuditLogService;
use Illuminate\Http\Request;

/**
 * Legacy Passport extension surface over supplier_bills.
 *
 * Phase 1a: left intact. New captures belong on
 * POST /api/starlink/provider-billing/entries (token ability
 * module.starlink.provider_billing). Prefer migrating clients there; do not
 * dual-write into provider_billing_entries from this shim until a deliberate
 * cutover.
 */
class SupplierExtensionController extends Controller
{
    public function __construct(protected SupplierBillAuditLogService $billAuditService) {}
    public function validateAccount(Request $request)
    {
        $supplier = $request->user()->supplier;

        if (!$supplier) {
            return $this->errorResponse(__('supplier.not_found'), 404);
        }

        return $this->successResponse([
            'valid' => true,
            'supplier_id' => $supplier->id,
            'currency' => $supplier->currency ?? 'USD',
        ], __('supplier.account_valid'));
    }

    public function storeRecord(StoreSupplierBillFromExtensionRequest $request)
    {
        $bill = $this->billAuditService->storeBill($request->validated());

        return $this->successResponse(
            new SupplierBillResource($bill->load('supplier')),
            __('supplier.created_successfully'),
            201
        );
    }

    public function dailySummary(Request $request)
    {
        $supplier = $request->user()?->supplier;

        if (!$supplier) {
            return $this->errorResponse(__('supplier.not_found'), 404);
        }

        $date = $request->input('date', now()->toDateString());

        $billsQuery = \App\Models\Supplier\SupplierBill::where('supplier_id', $supplier->id)
            ->whereDate('created_at', $date);

        $totalRealAmount = $billsQuery->sum('real_total');
        $recordsCount = $billsQuery->count();

        $mailbox = $this->billAuditService->mailboxStatus($date);

        return $this->successResponse([
            'supplier_id'         => $supplier->id,
            'date'                => $date,
            'total_real_amount'   => $totalRealAmount,
            'records_count'       => $recordsCount,
            'current_billing_acc' => $mailbox['billing_account'],
            'remaining_in_bucket' => $mailbox['remaining'],
        ], __('supplier.fetched_successfully'));
    }
}
