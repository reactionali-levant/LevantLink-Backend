<?php

namespace App\Services\Invoice;

use App\Enums\CustomerTypeEnum;
use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceDiscountTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Http\Requests\Invoice\ImportRequest;
use App\Imports\InvoicesImport;
use App\Models\Classification\Classification;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Billing\PaymentWay;
use App\Models\Billing\Transaction;
use App\Models\Invoice\InvoiceStatus;
use App\Models\Supplier\SupplierBill;
use App\Support\Billing\SpreadsheetSafeCell;
use App\Models\User\Customer;
use App\Repositories\Eloquent\Classification\ClassificationRepository;
use App\Repositories\Eloquent\Device\DeviceAccountRepository;
use App\Repositories\Eloquent\User\CustomerRepository;
use App\Repositories\Interfaces\Invoice\InvoiceInterface;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;
use App\Services\BaseService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Excel;
use ZipArchive;

/**
 * @property InvoiceInterface $repository
 */
class InvoiceService extends BaseService
{
    public function __construct(
        InvoiceInterface $invoiceInterface,
        protected ClassificationRepository $classificationRepository,
        protected CustomerRepository $customerRepository,
        protected InvoiceItemInterface $invoiceItemRepository,
        protected DeviceAccountRepository $deviceAccountRepository,
        protected Excel $excel
    ) {
        $this->setRepository($invoiceInterface);
    }

    public function getByCustomerId(int $customerId): Collection
    {
        return $this->repository->getByCustomerId($customerId);
    }

    public function getFiltered(array $filters = []): Collection
    {
        return $this->repository->getFiltered($filters);
    }

    public function findForUpdate(string|int $modelId): ?Invoice
    {
        return $this->repository->findForUpdate($modelId);
    }

    public function getTransactionsByCustomerId(int $customerId, array $filters = []): Collection
    {
        return Transaction::query()
            ->where('customer_id', $customerId)
            ->filter($filters)
            ->with(['paymentWay', 'invoice'])
            ->latest()
            ->get();
    }

    public function paginateTransactionsByCustomerId(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Transaction::query()
            ->where('customer_id', $customerId)
            ->filter($filters)
            ->with(['paymentWay', 'invoice'])
            ->latest()
            ->paginate($perPage);
    }

    public function payInvoice(int $invoiceId, array $data, int $authId): Invoice
    {
        return DB::transaction(function () use ($invoiceId, $data, $authId) {
            /** @var Invoice|null $invoice */
            $invoice = Invoice::lockForUpdate()->with(['customer.classification.parent', 'deviceAccount'])->find($invoiceId);

            if (! $invoice) {
                throw new Exception(__('invoice.not_found'));
            }

            $customer = $invoice->customer;
            $isOrderInvoice = (int) $invoice->invoice_type_id === InvoiceTypeEnum::ORDER_INVOICE->id();
            if (! $customer || ($invoice->classification_id && ! $isOrderInvoice)) {
                throw new Exception(__('invoice.can_not_pay_government'));
            }

            if (! is_null($invoice->parent_id) && $customer->type !== CustomerTypeEnum::GOVERNMENT_AGENCY) {
                throw new Exception(__('invoice.child_invoice_must_be_government_agency'));
            }

            $paidId = InvoiceStatusEnum::PAID->id();
            if ($invoice->paid_at !== null || $invoice->invoice_status_id === $paidId) {
                throw new Exception(__('invoice.already_paid'));
            }

            if (! in_array($invoice->invoice_status_id, [
                InvoiceStatusEnum::PENDING->id(),
                InvoiceStatusEnum::DUE->id(),
                InvoiceStatusEnum::OVERDUE->id()
            ])) {
                throw new Exception(__('invoice.cannot_pay_not_pending'));
            }

            $parentClassification = null;

            $amountToDeduct = (float) $invoice->total;

            if ($customer->type?->value == CustomerTypeEnum::GOVERNMENT_AGENCY->value) {
                $directClassification = $customer->classification;
                $parentClassification = $directClassification?->parent_id ? $directClassification->parent : $directClassification;

                if (! $parentClassification) {
                    throw new Exception(__('classification.not_found'));
                }

                $parentClassification = Classification::where('id', $parentClassification->id)->lockForUpdate()->first();

                $balance = (float) $parentClassification->balance - $amountToDeduct;
                $this->classificationRepository->updateByModel($parentClassification, ['balance' => $balance]);
            } else {
                $lockedCustomer = Customer::where('id', $customer->id)->lockForUpdate()->first();

                $balance = (float) $lockedCustomer->balance - $amountToDeduct;
                $this->customerRepository->updateByModel($lockedCustomer, ['balance' => $balance]);
            }

            if ($isOrderInvoice) {
                unset($data['real_total']);
            }

            $data['paid_at'] = now();
            $data['invoice_status_id'] = $paidId;
            $data['paid_by_id'] = $authId;

            $this->repository->updateByModel($invoice, $data);

            if ($invoice->parent_id) {
                $parentInvoice = Invoice::where('id', $invoice->parent_id)->lockForUpdate()->first();

                if ($parentInvoice) {
                    $remainingCount = Invoice::where('parent_id', $parentInvoice->id)
                        ->whereNotIn('invoice_status_id', [$paidId, InvoiceStatusEnum::CANCELLED->id()])
                        ->where('id', '!=', $invoice->id)
                        ->count();

                    if ($remainingCount === 0) {
                        $this->repository->updateByModel($parentInvoice, [
                            'invoice_status_id' => $paidId,
                            'paid_at'           => now(),
                            'paid_by_id'        => $authId,
                        ]);
                    }
                }
            }

            Transaction::create([
                'invoice_id'        => $invoice->id,
                'customer_id'       => $invoice->customer_id,
                'classification_id' => $parentClassification?->id ?? null,
                'amount'            => $amountToDeduct,
                'payment_way_id'    => $data['payment_way_id'],
                'type'              => TransactionTypeEnum::CREDIT,
                'status'            => TransactionStatusEnum::COMPLETED,
                'note'              => $data['note'] ?? __('invoice.payment_note', ['id' => $invoice->id]),
            ]);

            $deviceAccount = $invoice->deviceAccount ?? null;
            if ($invoice->invoice_type_id === InvoiceTypeEnum::MONTHLY_INVOICE->id() && $deviceAccount) {
                $this->renew($deviceAccount);
            }

            return $invoice->fresh(['transaction', 'customer', 'classification', 'paidBy', 'status', 'type', 'deviceAccount']);
        }, 3);
    }

    public function renew(DeviceAccount $account): void
    {
        if ($account->status === DeviceAccountsStatusEnum::TERMINATED)
            return;

        $fromDate = $account->expiry && $account->expiry->isFuture()
            ? $account->expiry->copy()
            : now();

        $newExpiry = $fromDate->addMonthNoOverflow();
        $newStatus = $account->status === DeviceAccountsStatusEnum::SUSPENDED
            ? DeviceAccountsStatusEnum::SUSPENDED->value
            : DeviceAccountsStatusEnum::ACTIVE->value;

        $this->deviceAccountRepository->updateByModel($account, [
            'expiry' => $newExpiry,
            'status' => $newStatus,
        ]);

        $this->createMonthlyInvoice($account);
    }

    public function createMonthlyInvoice(DeviceAccount $account, ?string $dueAt = null): ?Model
    {
        return DB::transaction(fn () => $this->storeMonthlyInvoice($account, $dueAt), 3);
    }

    private function storeMonthlyInvoice(DeviceAccount $account, ?string $dueAt): ?Model
    {
        $services = $account->deviceAccountServices()
            ->with(['subscription' => fn ($subscriptions) => $subscriptions->sharedLock()])
            ->get();
        $items = [];
        $total = 0.0;
        foreach ($services as $deviceAccountService) {
            $subscription = $deviceAccountService->subscription;

            if (! $subscription) {
                continue;
            }

            $price = (float) $subscription->price;
            $items[] = [
                'service_id'      => $subscription->id,
                'device_model_id' => null,
                'quantity'        => 1,
                'price'           => $price,
            ];
            $total += $price;
        }

        if ($items === [] || $total <= 0)
            return null;

        $dueAt = $dueAt ?? $account->expiry?->toDateString();

        $hasPendingMonthly = $this->repository->accountHasPendingInvoice($account->id);
        if ($hasPendingMonthly)
            return null;

        if ($dueAt && $this->repository->accountHasMonthlyInvoiceOnDueDate($account->id, $dueAt))
            return null;

        $monthlyInvoice = $this->repository->create([
            'customer_id'       => $account->customer_id,
            'device_account_id' => $account->id,
            'invoice_type_id'   => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::PENDING->id(),
            'total'             => $total,
            'due_at'            => $dueAt ?? $account->expiry,
            'discount'          => 0,
        ]);

        if (! $monthlyInvoice)
            return null;

        foreach ($items as $item) {
            $this->invoiceItemRepository->create([
                'invoice_id'      => $monthlyInvoice->id,
                'service_id'      => $item['service_id'],
                'device_model_id' => $item['device_model_id'],
                'quantity'        => $item['quantity'],
                'price'           => $item['price'],
            ]);
        }

        return $monthlyInvoice;
    }

    protected function checkAndUpdateInvoiceStatus(Invoice $invoice): void
    {
        $totalPaid = $invoice->transaction()
            ->where('status', TransactionStatusEnum::COMPLETED)
            ->where('type', TransactionTypeEnum::CREDIT)
            ->sum('amount');

        if ($totalPaid >= $invoice->total) {
            $this->repository->update($invoice->id, [
                'paid_at' => now(),
            ]);
        }
    }

    public function getAllPaymentWays(array $filters = []): Collection
    {
        return $this->repository->getAllPaymentWays($filters);
    }

    public function paginatePaymentWays(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return PaymentWay::query()
            ->filter($filters)
            ->paginate($perPage);
    }

    public function classificationInvoices($classificationId, int $perPage = 15): LengthAwarePaginator
    {
        return Invoice::query()
            ->where('classification_id', $classificationId)
            ->whereNull('customer_id')
            ->whereNull('parent_id')
            ->with(['paidBy', 'status', 'type'])
            ->paginate($perPage);
    }

    public function classificationAgencyInvoices(Classification $classification, int $perPage): LengthAwarePaginator
    {
        return Invoice::query()
            ->whereIn('customer_id', $classification->scopedAgencies()->select('id'))
            ->with(['type', 'status', 'customer:id,full_name,classification_id', 'customer.classification:id,name,parent_id'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function getByParentId(int $parentId, array $relations = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getByParentId($parentId, $relations, $perPage);
    }

    public function updateDueAndOverdueStatuses(): array
    {
        $today = now()->toDateString();
        $dueBy = now()->addDays(3)->toDateString();

        $overdue = $this->repository->markOverdueByDueDate($today);
        $due = $this->repository->markDueByDueDate($dueBy);

        return [
            'overdue' => $overdue,
            'due'     => $due,
        ];
    }
    public function generateNextMonthlyInvoicesForInactiveAccounts(): int
    {
        $created = 0;
        $overdueId = InvoiceStatusEnum::OVERDUE->id();

        $this->deviceAccountRepository->getExpiredOrSuspendedAccounts()
            ->each(function (DeviceAccount $account) use (&$created, $overdueId) {
                $lastUnpaid = $this->repository->getLastUnpaidMonthlyInvoice($account->id);

                if (! $lastUnpaid || (int) $lastUnpaid->invoice_status_id !== $overdueId || ! $lastUnpaid->due_at) {
                    return;
                }

                $nextDueAt = $lastUnpaid->due_at->copy()->addMonthNoOverflow()->toDateString();
                $invoice = $this->createMonthlyInvoice($account, $nextDueAt);

                if ($invoice) {
                    $created++;
                }
            });

        return $created;
    }

    public function addDiscount(int $invoiceId, float $discountAmount, string $discountType = 'fixed_amount'): Invoice
    {
        /** @var Invoice|null $invoice */
        $invoice = $this->repository->findById($invoiceId, ['*'], ['items']);

        if (! $invoice) {
            throw new \InvalidArgumentException(__('invoice.not_found'));
        }

        if (in_array((int) $invoice->invoice_status_id, [
            InvoiceStatusEnum::PAID->id(),
            InvoiceStatusEnum::CANCELLED->id(),
        ], true)) {
            throw new \InvalidArgumentException(__('invoice.cannot_discount_paid_or_cancelled'));
        }

        $subtotal = $invoice->relationLoaded('items') && $invoice->items->isNotEmpty()
            ? $invoice->items->sum(fn($item) => $item->price * $item->quantity)
            : (float) $invoice->total;

        $calculatedDiscount = $discountAmount;
        $newTotal = $subtotal;

        if ($discountType === 'percentage') {
            if ($discountAmount > 100) {
                throw new \InvalidArgumentException(__('invoice.percentage_discount_exceeds_limit'));
            }
            $calculatedDiscount = $subtotal * ($discountAmount / 100);
            $newTotal = max(0, $subtotal - $calculatedDiscount);
        } else {
            if ($discountAmount > $subtotal) {
                throw new \InvalidArgumentException(__('invoice.discount_exceeds_total'));
            }
            $newTotal = max(0, $subtotal - $discountAmount);
        }

        $invoice->discount_type = $discountType === 'percentage'
            ? InvoiceDiscountTypeEnum::PERCENTAGE->value
            : InvoiceDiscountTypeEnum::FIXED_AMOUNT->value;

        $invoice->discount = $discountAmount;
        $invoice->total = $newTotal;
        $invoice->save();

        return $invoice->fresh(['items']);
    }

    public function exportBiMonthlyBillsAsZip(int $supplierId, int $year, int $month, int $period): string
    {
        if ($period == 1) {
            $startDate = Carbon::create($year, $month, 1)->startOfDay()->toDateString();
            $endDate = Carbon::create($year, $month, 15)->endOfDay()->toDateString();
            $periodLabel = 'first_half_1_15';
        } else {
            $startDate = Carbon::create($year, $month, 16)->startOfDay()->toDateString();
            $endDate = Carbon::create($year, $month)->endOfMonth()->endOfDay()->toDateString();
            $periodLabel = 'second_half_16_end';
        }

        $bills = SupplierBill::with('deviceAccount:acc_number,alameen_code')
            ->where('supplier_id', $supplierId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->get()
            ->groupBy('operation_type');

        $uniqueBatch = time() . '_' . uniqid();
        $zipFileName = "supplier_bills_{$supplierId}_{$year}_{$month}_{$periodLabel}_{$uniqueBatch}.zip";
        $exportDir = storage_path('app/public/exports');

        if (!file_exists($exportDir)) {
            mkdir($exportDir, 0755, true);
        }

        $zipPath = $exportDir . '/' . $zipFileName;
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {

            foreach ($bills as $classification => $groupBills) {
                $safeClassificationName = preg_replace('/[^A-Za-z0-9_\-]/', '_', ($classification ?? 'general'));
                $csvFileName = 'classification_' . $safeClassificationName . '_' . $uniqueBatch . '.csv';
                $csvPath = $exportDir . '/' . $csvFileName;

                $file = fopen($csvPath, 'w');

                fwrite($file, "\xEF\xBB\xBF");

                fputcsv($file, [
                    'المعرف (ID)',
                    'حساب ستارلينك (Starlink Account)',
                    'الإجمالي الحقيقي(Real Total)',
                    'العملة (Currency)',
                    'كود الأمين (Alameen Code)',
                    'حساب الفوترة (Billing Account)',
                    'نوع العملية (Operation Type)',
                    'فترة الدورة المحاسبية (Billing Cycle Period)',
                    'تاريخ الإنشاء (Created At)'
                ]);

                foreach ($groupBills as $bill) {
                    $operationTypeVal = $bill->operation_type;
                    if ($operationTypeVal instanceof \App\Enums\OperationTypeEnum) {
                        $operationTypeVal = $operationTypeVal->label();
                    }

                    fputcsv($file, [
                        $bill->id,
                        $bill->starlink_acc_number,
                        $bill->real_total,
                        $bill->starlink_currency,
                        SpreadsheetSafeCell::neutralise($bill->deviceAccount?->alameen_code) ?? '-',
                        $bill->billing_account,
                        $operationTypeVal,
                        ($period == 1 ? 'النصف الأول (1-15)' : 'النصف الثاني (16-النهاية)'),
                        $bill->created_at,
                    ]);
                }

                fclose($file);
                $zip->addFile($csvPath, $csvFileName);
            }

            $zip->close();

            foreach ($bills as $classification => $groupBills) {
                $safeClassificationName = preg_replace('/[^A-Za-z0-9_\-]/', '_', ($classification ?? 'general'));
                $csvFileName = 'classification_' . $safeClassificationName . '_' . $uniqueBatch . '.csv';
                @unlink($exportDir . '/' . $csvFileName);
            }
        }

        return $zipPath;
    }

    public function import(ImportRequest $request)
    {
        DB::transaction(function () use ($request) {
            $this->excel->import(new InvoicesImport, $request->file('file'));
        });

        return true;
    }
}
