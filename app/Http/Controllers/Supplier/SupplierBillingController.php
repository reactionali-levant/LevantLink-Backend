<?php

namespace App\Http\Controllers\Supplier;

use App\Exports\SupplierBillsLedgerExport;
use App\Http\Controllers\Controller;
use App\Http\Resources\Supplier\SupplierBillResource;
use App\Models\Supplier\SupplierDailySettlement;
use App\Services\Supplier\SupplierBillAttachmentService;
use App\Services\Supplier\SupplierBillAuditLogService;
use App\Services\Supplier\SupplierBillingLedgerService;
use App\Services\Supplier\SupplierDailySettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class SupplierBillingController extends Controller
{
    public function __construct(
        protected SupplierBillingLedgerService $ledger,
        protected SupplierBillAuditLogService $bills,
        protected SupplierDailySettlementService $settlements,
        protected SupplierBillAttachmentService $attachments,
    ) {}

    public function summary(Request $request): JsonResponse
    {
        try {
            return $this->successResponse(
                $this->ledger->summary($this->filters($request)),
                __('supplier.fetched_successfully')
            );
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function entries(Request $request): JsonResponse
    {
        $perPage = in_array((string) $request->query('per_page'), ['20', '50', '100'], true)
            ? (int) $request->query('per_page')
            : 20;

        try {
            $page = $this->ledger->filteredQuery($this->filters($request))->paginate($perPage);
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse([
            'bills' => collect($page->items())->map(fn ($bill) => $this->ledger->present($bill))->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ], __('supplier.fetched_successfully'));
    }

    public function daily(Request $request): JsonResponse
    {
        $date = $this->date($request->query('date'));
        if ($date instanceof JsonResponse) {
            return $date;
        }

        return $this->successResponse(
            $this->ledger->daily($date),
            __('supplier.fetched_successfully')
        );
    }

    public function bucket(Request $request): JsonResponse
    {
        $date = $this->date($request->query('date'));
        if ($date instanceof JsonResponse) {
            return $date;
        }

        $billingAccount = trim((string) $request->query('billing_account', ''));
        $amount = trim((string) $request->query('amount', ''));
        if ($billingAccount === '' || $amount === '') {
            return $this->errorResponse('حساب الفوترة والمبلغ مطلوبان', 422);
        }

        try {
            return $this->successResponse(
                $this->ledger->bucket($date, $billingAccount, $amount),
                __('supplier.fetched_successfully')
            );
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function export(Request $request)
    {
        try {
            $query = $this->ledger->filteredQuery($this->filters($request));
        } catch (InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $fileName = 'supplier-billing_'.now()->format('Y_m_d_H_i_s').'.xlsx';

        return Excel::download(new SupplierBillsLedgerExport($query, $this->ledger), $fileName);
    }

    public function correct(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $bill = $this->bills->updateBill($id, [
            'real_total' => $validated['amount'],
        ], $validated['reason']);

        if (! $bill) {
            return $this->errorResponse(__('supplier.update_failed'), 404);
        }

        return $this->successResponse(
            new SupplierBillResource($bill),
            __('supplier.updated_successfully')
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $deleted = $this->bills->softDeleteBill($id, $validated['reason']);
        if (! $deleted) {
            return $this->errorResponse(__('supplier.delete_failed'), 404);
        }

        return $this->successResponse(null, __('supplier.deleted_successfully'));
    }

    public function settle(string $date): JsonResponse
    {
        $valid = $this->date($date);
        if ($valid instanceof JsonResponse) {
            return $valid;
        }

        $rows = $this->settlements->settleDate($valid);

        return $this->successResponse([
            'date' => $valid,
            'settled' => $rows !== [],
            'count' => count($rows),
        ], __('supplier.updated_successfully'));
    }

    public function revert(string $date): JsonResponse
    {
        $valid = $this->date($date);
        if ($valid instanceof JsonResponse) {
            return $valid;
        }

        $this->settlements->revertDate($valid);

        return $this->successResponse([
            'date' => $valid,
            'settled' => false,
        ], __('supplier.updated_successfully'));
    }

    public function uploadEvidence(Request $request, string $date): JsonResponse
    {
        $valid = $this->date($date);
        if ($valid instanceof JsonResponse) {
            return $valid;
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $this->settlements->ensureForDate($valid);
        } catch (RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        $settlementRows = SupplierDailySettlement::query()
            ->whereDate('settlement_date', $valid)
            ->orderBy('id')
            ->get();

        $this->attachments->uploadForSettlements($settlementRows, $request->file('file'));

        return $this->successResponse(
            $this->ledger->daily($valid)['evidence'],
            __('supplier.attachment_uploaded_successfully'),
            201
        );
    }

    public function withdrawEvidence(int $id): JsonResponse
    {
        try {
            $this->attachments->deleteAttachment($id);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }

        return $this->successResponse(null, __('supplier.attachment_deleted_successfully'));
    }

    /**
     * @return array<string,mixed>
     */
    private function filters(Request $request): array
    {
        return $request->only([
            'month',
            'date',
            'billing_account',
            'amount',
            'operation_type',
            'search',
        ]);
    }

    private function date(mixed $raw): string|JsonResponse
    {
        $date = trim((string) $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return $this->errorResponse('التاريخ غير صالح', 422);
        }

        return $date;
    }
}
