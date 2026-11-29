<?php

namespace App\Http\Controllers\Invoice;

use App\Exports\InvoicesExport;
use App\Exports\PaymentWaysExport;
use App\Exports\TransactionsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\PayInvoiceRequest;
use App\Http\Requests\Invoice\AddDiscountRequest;
use App\Http\Requests\Invoice\ImportRequest;
use App\Http\Resources\Invoice\InvoiceResource;
use App\Http\Resources\Billing\PaymentWayResource;
use App\Http\Resources\Billing\TransactionResource;
use App\Models\Invoice\Invoice;
use App\Models\Billing\PaymentWay;
use App\Models\Billing\Transaction;
use App\Services\Invoice\InvoiceService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class InvoiceController extends Controller
{
    private const LINE_DETAIL_RELATIONS = [
        'items.service',
        'items.deviceModel',
        'order.customerDevices.deviceModel',
        'order.customerDevices.account',
        'order.customerDevice.deviceModel',
        'order.customerDevice.account',
        'deviceAccount.customerDevice.deviceModel',
    ];

    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(Invoice::filterKeys());

        $invoices = $this->invoiceService->paginateFiltered(
            $filters,
            ['items', 'type', 'status', 'customer', 'classification', 'paidBy'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            InvoiceResource::collection($invoices),
            Invoice::getAvailableFilters(),
            __('invoice.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $invoice = $this->invoiceService->findById(
            $id,
            ['*'],
            [
                'type',
                'status',
                'deviceAccount',
                'customer',
                'classification',
                'paidBy',
                ...self::LINE_DETAIL_RELATIONS,
            ]
        );

        if (! $invoice) {
            return $this->errorResponse(
                __('invoice.not_found'),
                404
            );
        }

        return $this->successResponse(
            InvoiceResource::make($invoice),
            __('invoice.details_fetched')
        );
    }

    public function getInvoiceByCustomer(Request $request, int $customerId): JsonResponse
    {
        $filters = array_merge(
            $request->only(Invoice::filterKeys()),
            ['customer_id' => $customerId]
        );

        $invoices = $this->invoiceService->paginateFiltered(
            $filters,
            ['type', 'status'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            InvoiceResource::collection($invoices),
            Invoice::getAvailableFilters(),
            __('invoice.customer_invoices_fetched')
        );
    }

    public function getTransactionByCustomer(Request $request, int $customerId): JsonResponse
    {
        $transactions = $this->invoiceService->getTransactionsByCustomerId($customerId);

        return $this->successResponse(
            TransactionResource::collection($transactions),
            __('invoice.customer_transactions_fetched')
        );
    }

    public function payInvoice(PayInvoiceRequest $request, int $id): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->payInvoice($id, $request->validated(), Auth::id());
            return $this->successResponse(InvoiceResource::make($invoice), __('invoice.paid_successfully'));
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422
            );
        }
    }

    public function getAllPaymentWays(Request $request): JsonResponse
    {
        $filters = $request->only(PaymentWay::filterKeys());

        $paymentWays = $this->invoiceService->paginatePaymentWays(
            $filters,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            PaymentWayResource::collection($paymentWays),
            PaymentWay::getAvailableFilters(),
            __('payment_way.fetched_successfully')
        );
    }

    public function getByParentId(Request $request, int $parentId): JsonResponse
    {
        $invoices = $this->invoiceService->getByParentId(
            $parentId,
            ['deviceAccount', ...self::LINE_DETAIL_RELATIONS],
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            InvoiceResource::collection($invoices),
            Invoice::getAvailableFilters(),
            __('invoice.fetched_successfully')
        );
    }

    public function addDiscount(AddDiscountRequest $request, int $id): JsonResponse
    {
        try {
            $invoice = $this->invoiceService->addDiscount(
                $id,
                (float) $request->validated('amount'),
                $request->validated('type'),
            );

            return $this->successResponse(
                InvoiceResource::make($invoice),
                __('invoice.discount_added_successfully'),
            );
        } catch (Exception $e) {
            return $this->errorResponse(
                $e->getMessage(),
                422
            );
        }
    }

    public function exportExcel(Request $request)
    {
        $filters = $request->only(Invoice::filterKeys());
        $fileName = 'invoices_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

        return Excel::download(new InvoicesExport($filters), $fileName);
    }

    public function export(Request $request)
    {
        $filters = $request->only(Transaction::filterKeys());

        $fileName = 'transactions_' . now()->format('Y_m_d_H_i_s') . '.xlsx';

        return Excel::download(new TransactionsExport($filters), $fileName);
    }

    public function exportBiMonthly(Request $request)
    {
        $supplier = $request->user()?->supplier;

        if (!$supplier) {
            return $this->errorResponse(
                __('supplier.not_found'),
                404
            );
        }

        $year = $request->input('year', now()->year);
        $month = $request->input('month', now()->month);
        $period = $request->input('period', 1);

        $zipPath = $this->invoiceService->exportBiMonthlyBillsAsZip($supplier->id, $year, $month, $period);

        if (!file_exists($zipPath)) {
            return $this->errorResponse(
                __('invoice.failed_archived_file'),
                500
            );
        }

        return response()->download($zipPath)->deleteFileAfterSend(true);
    }

    public function import(ImportRequest $request)
    {
        try {
            $this->invoiceService->import($request);

            return $this->successResponse(null, __('invoice.imported_successfully'));
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }
}
