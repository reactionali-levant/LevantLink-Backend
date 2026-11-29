<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\ProviderBilling\ProviderBillingInvoiceBatch;
use App\Models\ProviderBilling\ProviderBillingInvoiceMonth;
use App\Models\User\User;
use App\Services\ProviderBilling\Invoicing\InvoiceArtifactBuilder;
use App\Services\ProviderBilling\Invoicing\InvoiceGenerationResult;
use App\Services\ProviderBilling\Invoicing\InvoiceGenerator;
use App\Services\ProviderBilling\Invoicing\InvoicePeriodPolicy;
use App\Services\ProviderBilling\Invoicing\InvoicePeriodPolicyConflictException;
use App\Services\ProviderBilling\Invoicing\InvoicePopulation;
use App\Services\ProviderBilling\Invoicing\InvoicePopulationIncompleteException;
use App\Services\ProviderBilling\ProviderBillingAuthorizer;
use App\Support\Billing\InvoicePeriod;
use App\Support\Billing\ProviderBillingBusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Classification invoices — generate, inspect, download.
 */
final class ProviderBillingInvoiceController extends Controller
{
    public function __construct(
        private readonly ProviderBillingAuthorizer $authorizer,
        private readonly InvoicePeriodPolicy $policy,
        private readonly InvoicePopulation $population,
        private readonly InvoiceGenerator $generator,
    ) {}

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayGenerateInvoices($user)) {
            return $this->deny();
        }

        $request->validate([
            'billing_month' => ['prohibited'],
            'period_index' => ['prohibited'],
        ]);

        try {
            $chosenAt = CarbonImmutable::now();
            $period = InvoicePeriod::month(ProviderBillingBusinessTime::currentMonth($chosenAt));
            $result = $this->generator->generate($period, $user);
        } catch (InvoicePopulationIncompleteException $e) {
            return response()->json([
                'code' => 'invoice_population_incomplete',
                'message' => 'تعذّر إصدار الفواتير. تحقق من مطابقة دفعات المورّد مع فواتير العملاء وبنود الاشتراك للحسابات المذكورة، ثم أعد التصدير.',
                'rejections' => $e->rejections,
            ], 422);
        } catch (InvoicePeriodPolicyConflictException $e) {
            return response()->json([
                'code' => 'invoice_period_policy_conflict',
                'message' => 'هذا الشهر صدرت له فواتير بنظام فترة مختلف (شهر كامل مقابل نصفَي الشهر). الفواتير السابقة تبقى قابلة للتنزيل، ولا يُعاد تصديره بنظام آخر حتى لا تُحتسب المدفوعات مرتين.',
            ], 422);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === InvoicePeriodPolicy::ERR_MONTH_LOCK_TIMEOUT) {
                return $this->json(InvoicePeriodPolicy::ERR_MONTH_LOCK_TIMEOUT, 409);
            }

            throw $e;
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422);
        }

        return response()->json($this->present($result));
    }

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayGenerateInvoices($user)) {
            return $this->deny();
        }

        $data = $request->validate([
            'billing_month' => ['sometimes', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'period_index' => ['sometimes', 'string', 'in:'.InvoicePeriod::INDEX_A.','.InvoicePeriod::INDEX_B.','.InvoicePeriod::INDEX_MONTH],
        ]);

        $billingMonth = $data['billing_month'] ?? ProviderBillingBusinessTime::currentMonth();
        $index = $data['period_index'] ?? InvoicePeriod::INDEX_MONTH;

        $batch = $this->latest($billingMonth, $index);
        $splitDay = $this->policy->splitDayFor($billingMonth);
        $period = match ($index) {
            InvoicePeriod::INDEX_MONTH => InvoicePeriod::month($billingMonth),
            InvoicePeriod::INDEX_A => InvoicePeriod::a($billingMonth, $splitDay),
            default => InvoicePeriod::b($billingMonth, $splitDay),
        };

        return response()->json([
            'billing_month' => $billingMonth,
            'period_index' => $index,
            'period_start' => $period->start->toDateString(),
            'period_end' => $period->end->toDateString(),
            'split_day' => $splitDay,
            'batch_id' => $batch?->id,
            'revision' => $batch?->revision,
            'generated_at' => $batch?->generated_at?->toDateTimeString(),
            'entry_count' => $batch?->entry_count,
            'unclassified_count' => $batch?->unclassified_count,
            'classification_file_count' => $batch?->classification_file_count,
            'total_customer_due_usd' => $batch === null ? null : (string) $batch->total_customer_due_usd,
            'global_undated_count' => $this->population->globalUndatedCount(),
        ]);
    }

    public function download(Request $request, int $batch): StreamedResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayGenerateInvoices($user)) {
            return $this->deny();
        }

        $row = ProviderBillingInvoiceBatch::query()->find($batch);
        if ($row === null) {
            return $this->json('invoice_batch_not_found', 404);
        }

        $disk = Storage::disk(InvoiceArtifactBuilder::DISK);
        if (! $disk->exists($row->zip_disk_path)) {
            return $this->json('invoice_artifact_missing', 410);
        }

        return $disk->download(
            $row->zip_disk_path,
            sprintf('invoices-%s-%s-rev%d.zip', $row->billingMonth(), $row->period_index, $row->revision),
        );
    }

    public function settings(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayConfigureInvoices($user)) {
            return $this->deny();
        }

        return response()->json($this->settingsPayload());
    }

    public function updateSettings(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayConfigureInvoices($user)) {
            return $this->deny();
        }

        $data = $request->validate([
            'split_day' => ['required', 'integer'],
        ]);

        try {
            $this->policy->changeSplitDay((int) $data['split_day'], $user);
        } catch (InvalidArgumentException $e) {
            $status = $e->getMessage() === InvoicePeriodPolicy::ERR_MONTH_ALREADY_ANCHORED ? 409 : 422;

            return $this->json($e->getMessage(), $status);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === InvoicePeriodPolicy::ERR_MONTH_LOCK_TIMEOUT) {
                return $this->json(InvoicePeriodPolicy::ERR_MONTH_LOCK_TIMEOUT, 409);
            }

            throw $e;
        }

        return response()->json($this->settingsPayload());
    }

    /** @return array<string,mixed> */
    private function settingsPayload(): array
    {
        $currentMonth = InvoicePeriodPolicy::currentMonth();
        $nextMonth = InvoicePeriodPolicy::nextEffectiveMonth();

        return [
            'current_month' => $currentMonth,
            'current_split_day' => $this->policy->splitDayFor($currentMonth),
            'next_effective_month' => $nextMonth,
            'next_split_day' => $this->policy->splitDayFor($nextMonth),
            'next_month_anchored' => ProviderBillingInvoiceMonth::query()
                ->where('billing_month', $nextMonth)->exists(),
        ];
    }

    /** @return array<string,mixed> */
    private function present(InvoiceGenerationResult $result): array
    {
        $batch = $result->batch;

        return [
            'created' => $result->created,
            'has_previous_revision' => $result->hasPreviousRevision,
            'batch_id' => (int) $batch->id,
            'billing_month' => $batch->billingMonth(),
            'period_index' => $batch->period_index,
            'period_start' => $batch->period_start->toDateString(),
            'period_end' => $batch->period_end->toDateString(),
            'split_day_used' => (int) $batch->split_day_used,
            'revision' => (int) $batch->revision,
            'entry_count' => (int) $batch->entry_count,
            'unclassified_count' => (int) $batch->unclassified_count,
            'classification_file_count' => (int) $batch->classification_file_count,
            'total_customer_due_usd' => (string) $batch->total_customer_due_usd,
            'zip_sha256' => $batch->zip_sha256,
            'global_undated_count' => $this->population->globalUndatedCount(),
            'diff' => [
                'new' => $result->diff->newEntryIds,
                'removed' => $result->diff->removedEntryIds,
                'billing_changed' => $result->diff->billingChangedEntryIds,
                'master_data_changed' => $result->diff->masterDataChangedEntryIds,
                'total_changes' => $result->diff->totalChanges(),
            ],
        ];
    }

    private function latest(string $billingMonth, string $periodIndex): ?ProviderBillingInvoiceBatch
    {
        return ProviderBillingInvoiceBatch::query()
            ->whereHas('invoiceMonth', fn ($query) => $query->where('billing_month', $billingMonth))
            ->where('period_index', $periodIndex)
            ->orderByDesc('revision')
            ->first();
    }

    private function deny(): JsonResponse
    {
        return $this->json('permission_denied', 403);
    }

    private function json(string $code, int $status): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $status === 403 ? 'Forbidden' : ($status === 404 ? 'Not found' : 'Validation error'),
        ], $status);
    }
}
