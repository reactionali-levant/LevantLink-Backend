<?php

namespace App\Http\Controllers\Classification;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classification\RechargeClassificationRequest;
use App\Http\Requests\Classification\StoreClassificationRequest;
use App\Http\Requests\Classification\UpdateClassificationRequest;
use App\Http\Requests\Classification\WithdrawClassificationRequest;
use App\Http\Resources\Billing\TransactionResource;
use App\Http\Resources\Classification\ClassificationDetailsResource;
use App\Http\Resources\Classification\ClassificationResource;
use App\Http\Resources\Classification\InvoiceResource;
use App\Http\Resources\Classification\RegisterClassificationResource;
use App\Http\Resources\Customer\CustomerListResource;
use App\Models\Billing\Transaction;
use App\Models\Classification\Classification;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Services\Classification\ClassificationService;
use App\Services\Invoice\InvoiceService;
use App\Services\Transaction\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Exception;

class ClassificationController extends Controller
{
    public function __construct(
        protected ClassificationService $classificationService,
        protected InvoiceService $invoiceService,
        protected TransactionService $transactionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Classification::filterKeys(),
            ['search', 'with_children']
        ));
        $filters['only_parent'] = 1;
        $classifications = $this->classificationService->paginateFiltered($filters, [], '*', $request->integer('per_page', 15));

        return $this->sendResponseWithPaginate(
            ClassificationResource::collection($classifications),
            Classification::getAvailableFilters(),
            __('classification.fetched_successfully')
        );
    }

    public function registerClassifications(): JsonResponse
    {
        $classifications = $this->classificationService->getRegisterClassifications();

        return $this->successResponse(
            RegisterClassificationResource::collection($classifications),
            __('classification.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $classification = $this->classificationService->findById($id);

        if (! $classification) {
            return $this->errorResponse(__('classification.not_found'), 404);
        }

        $classification->load(['children', 'parent'])->loadCount('agencies');
        $classification->order_agencies_count = $classification->scopedAgencies()->count();

        return $this->successResponse(
            ClassificationDetailsResource::make($classification),
            __('classification.details_fetched')
        );
    }

    public function store(StoreClassificationRequest $request): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['name']) && is_array($validated['name'])) {
            $validated['name'] = json_encode([
                'ar' => $validated['name']['ar'] ?? '',
                'en' => $validated['name']['en'] ?? '',
            ]);
        }

        $classification = $this->classificationService->create($validated);

        return $this->successResponse(
            ClassificationResource::make($classification),
            __('classification.created_successfully'),
            201
        );
    }

    public function update(UpdateClassificationRequest $request, int $id): JsonResponse
    {
        $classification = $this->classificationService->findById($id);

        if (! $classification) {
            return $this->errorResponse(__('classification.not_found'), 404);
        }

        $validated = $request->validated();

        if (isset($validated['name']) && is_array($validated['name'])) {
            $currentName = is_array($classification->name) ? $classification->name : [];

            foreach ($validated['name'] as $locale => $value) {
                if (! is_null($value) && $value !== '') {
                    $currentName[$locale] = $value;
                }
            }

            $validated['name'] = $currentName;
        }

        $this->classificationService->update($id, $validated);

        $classification->refresh();
        $classification->load('children');

        return $this->successResponse(
            ClassificationResource::make($classification),
            __('classification.updated_successfully')
        );
    }

    public function destroy(int $id): JsonResponse
    {
        $classification = $this->classificationService->findById($id);

        if (! $classification) {
            return $this->errorResponse(__('classification.not_found'), 404);
        }

        $this->classificationService->deleteById($id);

        return $this->successResponse(null, __('classification.deleted_successfully'));
    }

    public function getCustomers(Request $request, int $id): JsonResponse
    {
        $classification = $this->classificationService->findById($id);

        if (! $classification) {
            return $this->errorResponse(__('classification.not_found'), 404);
        }

        $customers = $this->classificationService->getCustomers(
            $id,
            $request->integer('per_page', 15),
            $request->routeIs('classifications.agencies')
        );

        return $this->sendResponseWithPaginate(
            CustomerListResource::collection($customers),
            Customer::getAvailableFilters(),
            __('customer.fetched_successfully')
        );
    }

    public function recharge(RechargeClassificationRequest $request, Classification $classification): JsonResponse
    {
        $updatedClassification = $this->classificationService->rechargeBalance(
            $classification,
            (float) $request->validated('amount')
        );

        $updatedClassification->load(['children']);

        return $this->successResponse(
            ClassificationResource::make($updatedClassification),
            __('classification.recharged_successfully')
        );
    }

    public function getTransactions(Request $request, int $id): JsonResponse
    {
        $transactions = $this->transactionService->classificationTransactions($id, $request->integer('per_page', 15));

        return $this->sendResponseWithPaginate(TransactionResource::collection($transactions), Transaction::getAvailableFilters(), __('transaction.fetched_successfully'));
    }

    public function getInvoices(Request $request, int $id): JsonResponse
    {
        $invoices = $this->invoiceService->classificationInvoices($id, $request->integer('per_page', 15));

        return $this->sendResponseWithPaginate(InvoiceResource::collection($invoices), Invoice::getAvailableFilters(), __('invoice.fetched_successfully'));
    }

    public function getAgencyInvoices(Request $request, Classification $classification): JsonResponse
    {
        $invoices = $this->invoiceService->classificationAgencyInvoices(
            $classification,
            min(100, max(1, $request->integer('per_page', 25)))
        );

        return $this->sendResponseWithPaginate(InvoiceResource::collection($invoices), [], __('invoice.fetched_successfully'));
    }

    public function withdraw(WithdrawClassificationRequest $request, int $id): JsonResponse
    {
        try {
            $classification = $this->classificationService->withdraw(
                $id,
                (float) $request->validated('amount')
            );

            return $this->successResponse(
                ClassificationResource::make($classification),
                __('classification.withdrawn_successfully')
            );
        } catch (Exception $e) {
            $statusCode = $e->getCode() >= 400 && $e->getCode() <= 500 ? $e->getCode() : 422;

            return $this->errorResponse(
                $e->getMessage(),
                $statusCode
            );
        }
    }
}
