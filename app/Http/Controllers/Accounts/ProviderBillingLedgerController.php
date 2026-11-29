<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Platform\Auth\Services\PlatformPermissionService;
use App\Services\ProviderBilling\ProviderBillingAuthorizer;
use App\Services\ProviderBilling\ProviderBillingCorrectionService;
use App\Services\ProviderBilling\ProviderBillingDailyBreakdown;
use App\Services\ProviderBilling\ProviderBillingDaySettlementService;
use App\Services\ProviderBilling\ProviderBillingDeletionService;
use App\Services\ProviderBilling\ProviderBillingExportService;
use App\Services\ProviderBilling\ProviderBillingFullCorrectionService;
use App\Services\ProviderBilling\ProviderBillingLedger;
use App\Services\ProviderBilling\ProviderBillingViewScope;
use App\Services\ProviderBilling\ProviderInvoiceEvidenceService;
use App\Support\Billing\MoneyCents;
use App\Support\Billing\ProviderBillingBusinessTime;
use App\Support\Billing\UsdAmount;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * Finance workspace over provider_billing_entries (session + Spatie permissions).
 */
final class ProviderBillingLedgerController extends Controller
{
    public function __construct(
        private readonly ProviderBillingAuthorizer $authorizer,
        private readonly ProviderBillingLedger $ledger,
        private readonly ProviderBillingDailyBreakdown $breakdown,
        private readonly ProviderBillingCorrectionService $corrections,
        private readonly ProviderBillingDeletionService $deletions,
        private readonly ProviderBillingDaySettlementService $settlements,
        private readonly ProviderInvoiceEvidenceService $evidence,
        private readonly ProviderBillingExportService $exports,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $scope = $this->requireScope($request);
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        try {
            $filters = $this->filters($request, $scope);
            $filters['needs_review'] = $request->query('needs_review') === '1';
            $query = $this->ledger->query($filters);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422);
        }

        $page = $query->with('recordedBy')->paginate($this->perPage($request));

        return response()->json([
            'data' => $this->ledger->presentMany($page->items(), $this->showsAmeen($request->user())),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $scope = $this->requireScope($request);
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        try {
            $filters = $this->filters($request, $scope);
            if (! is_string($filters['month'] ?? null) || $filters['month'] === '') {
                $filters['month'] = ProviderBillingBusinessTime::currentMonth();
            }
            $totals = $this->ledger->summary($filters);
            $days = $this->breakdown->daysInMonth($this->ledger->query($filters), $filters['month']);
            $paid = $this->settlements->paidDaysInMonth($filters['month']);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422);
        }

        return response()->json($totals + [
            'month' => $filters['month'],
            'timezone' => ProviderBillingBusinessTime::zone(),
            'days' => array_map(static fn (array $day): array => $day + ['is_paid' => isset($paid[$day['date']])], $days),
        ]);
    }

    public function daily(Request $request): JsonResponse
    {
        $scope = $this->requireScope($request);
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        $date = $this->calendarDate($request->query('date', ProviderBillingBusinessTime::day(now())->toDateString()));
        if ($date instanceof JsonResponse) {
            return $date;
        }

        $summary = $this->breakdown->forDate(
            $this->ledger->scopeQuery($scope),
            $date,
        );

        $settlementRow = $summary['entry_count'] > 0 ? $this->settlements->forDay($date) : null;
        $settlement = $this->settlements->present($settlementRow);

        return response()->json($summary + [
            'settled' => $settlement['is_paid'],
            'settlement' => $settlement,
            'evidence' => $scope->coversBillingDay($this->authorizer->billingDayForDate($date))
                ? $this->evidence->listForDate($date)
                : [],
        ]);
    }

    public function dailyEntries(Request $request): JsonResponse
    {
        $scope = $this->requireScope($request);
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        $date = $this->calendarDate($request->query('date'));
        if ($date instanceof JsonResponse) {
            return $date;
        }

        $mailbox = $request->query('billing_account') ?? '';
        if (! $request->has('billing_account') || is_array($mailbox)) {
            return $this->json('validation_error', 422);
        }

        $amount = $request->query('amount_usd');
        if (! is_string($amount) || preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $amount) !== 1
            || ($cents = MoneyCents::fromDecimalString($amount)) <= 0) {
            return $this->json('invalid_amount_usd', 422);
        }

        $filters = $this->filters($request, $scope);
        unset($filters['billing_account'], $filters['date']);
        $first = $date->startOfMonth();
        $filters['months'] = [$first->subMonth()->format('Y-m'), $first->format('Y-m'), $first->addMonth()->format('Y-m')];
        $filters['paid_on_dates'] = [$date->toDateString()];
        $filters['bucket_billing_account'] = (string) $mailbox;
        $filters['bucket_amount_usd'] = MoneyCents::toDecimalString($cents);

        try {
            $page = $this->ledger->query($filters)->with('recordedBy')->paginate($this->perPage($request));
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422);
        }

        return response()->json([
            'data' => $this->ledger->presentMany($page->items(), $this->showsAmeen($request->user())),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
                'bucket' => [
                    'billing_account' => $mailbox === '' ? null : $mailbox,
                    'amount_usd' => $filters['bucket_amount_usd'],
                ],
            ],
        ]);
    }

    public function correct(Request $request, string $entry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayCorrect($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $row = $this->authorizer->entryInScopeFor($user, $entry, $this->ledger);
        if ($row === null) {
            return $this->json('provider_billing_entry_not_found', 404);
        }

        $data = $request->validate([
            'amount_usd' => ['required'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        if (UsdAmount::tryParse($data['amount_usd']) === null) {
            return $this->json(UsdAmount::ERR_INVALID, 422);
        }

        try {
            $updated = $this->corrections->correct(
                $user,
                $row,
                UsdAmount::parse($data['amount_usd'])->forStorage(),
                $data['reason'],
            );
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 409);
        }

        return response()->json([
            'outcome' => 'corrected',
            'entry_id' => $updated->public_id,
            'amount_usd' => $updated->amount_usd,
        ]);
    }

    public function correctFully(
        Request $request,
        string $entry,
        ProviderBillingFullCorrectionService $corrections,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayCorrectFully($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:1', 'max:500'],
            'changes' => ['required', 'array', 'min:1'],
            'changes.acc' => ['sometimes', 'string', 'max:64'],
            'changes.billing_account' => ['sometimes', 'nullable', 'string', 'max:32'],
            'changes.operation_type' => ['sometimes', 'nullable', 'string', 'max:32'],
            'changes.amount_usd' => ['sometimes', 'string', 'max:16'],
            'changes.supplier_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'changes.recorded_at' => ['sometimes', 'string', 'max:40'],
            'changes.paid_on' => ['sometimes', 'string', 'max:32'],
            'changes.due_date' => ['sometimes', 'string', 'max:32'],
            'changes.billing_cycle_start' => ['sometimes', 'string', 'max:32'],
        ]);

        $changes = array_intersect_key(
            is_array($data['changes'] ?? null) ? $data['changes'] : [],
            array_flip(ProviderBillingFullCorrectionService::CORRECTABLE),
        );

        if ($changes === [] || trim($data['reason']) === '') {
            return $this->json('validation_error', 422);
        }

        if (array_key_exists('operation_type', $changes)
            && $changes['operation_type'] !== null
            && ! in_array($changes['operation_type'], ProviderBillingEntry::OPERATIONS, true)) {
            return $this->json('validation_error', 422);
        }

        if (array_key_exists('amount_usd', $changes)
            && UsdAmount::tryParse($changes['amount_usd']) === null) {
            return $this->json('invalid_amount_usd', 422);
        }

        $original = $this->authorizer->entryInScopeFor($user, $entry, $this->ledger);
        if ($original === null) {
            return $this->json('provider_billing_entry_not_found', 404);
        }

        try {
            $corrected = $corrections->correct($user, $original, $changes, trim($data['reason']));
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), match ($e->getMessage()) {
                ProviderBillingFullCorrectionService::ERR_NO_CHANGES => 422,
                default => 409,
            });
        }

        return response()->json([
            'outcome' => 'fully_corrected',
            'entry_id' => $corrected->public_id,
            'amount_usd' => $corrected->amount_usd,
        ]);
    }

    public function destroy(Request $request, string $entry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayDelete($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $row = $this->authorizer->entryInScopeFor($user, $entry, $this->ledger);
        if ($row === null) {
            return $this->json('provider_billing_entry_not_found', 404);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        try {
            $marked = $this->deletions->delete($user, $row, $data['reason']);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 409);
        }

        return response()->json([
            'outcome' => 'deleted',
            'entry_id' => $entry,
            'rows_marked' => $marked,
        ]);
    }

    public function settle(Request $request, string $date): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->maySettleDays($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $day = $this->calendarDate($date);
        if ($day instanceof JsonResponse) {
            return $day;
        }

        $settlement = $this->settlements->markPaid($user, $day);

        return response()->json([
            'outcome' => 'settled',
            'paid_on' => $day->toDateString(),
            'settlement_id' => $settlement->id,
        ]);
    }

    public function revert(Request $request, string $date): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->maySettleDays($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $day = $this->calendarDate($date);
        if ($day instanceof JsonResponse) {
            return $day;
        }

        $this->settlements->revert($user, $day);

        return response()->json([
            'outcome' => 'reverted',
            'paid_on' => $day->toDateString(),
        ]);
    }

    public function uploadEvidence(Request $request, string $date): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayManageEvidence($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $day = $this->calendarDate($date);
        if ($day instanceof JsonResponse) {
            return $day;
        }

        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['required', 'file', 'mimes:jpeg,jpg,png,webp', 'max:10240'],
        ]);

        $billingDay = $this->authorizer->billingDayForDate($day);
        $stored = 0;
        $duplicates = 0;
        $failed = [];

        foreach ($request->file('images', []) as $index => $file) {
            try {
                $result = $this->evidence->store($user, $day, $billingDay, $file);
                $result['outcome'] === 'duplicate' ? $duplicates++ : $stored++;
            } catch (InvalidArgumentException $e) {
                $failed[] = ['index' => (int) $index, 'code' => $e->getMessage()];
            } catch (Throwable) {
                $failed[] = ['index' => (int) $index, 'code' => 'internal_error'];
            }
        }

        return response()->json([
            'outcome' => $stored > 0 || $duplicates > 0 ? 'uploaded' : 'failed',
            'stored' => $stored,
            'duplicates' => $duplicates,
            'failed' => $failed,
            'evidence_date' => $day->toDateString(),
            'total_for_date' => $this->evidence->countForDate($day),
        ], $stored > 0 || $duplicates > 0 ? 201 : 422);
    }

    public function withdrawEvidence(Request $request, string $evidence): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $this->authorizer->mayManageEvidence($user)) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $row = \App\Models\ProviderBilling\ProviderInvoiceEvidence::query()
            ->where('public_id', $evidence)
            ->first();
        if ($row === null) {
            return $this->json('provider_invoice_evidence_not_found', 404);
        }

        try {
            $this->evidence->withdraw($user, $row, $data['reason']);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 409);
        }

        return response()->json(['outcome' => 'withdrawn', 'evidence_id' => $evidence]);
    }

    public function export(Request $request): BinaryFileResponse|JsonResponse
    {
        $scope = $this->requireScope($request);
        if ($scope instanceof JsonResponse) {
            return $scope;
        }

        /** @var User $user */
        $user = $request->user();

        try {
            $file = $this->exports->export($user, $this->filters($request, $scope));
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422);
        }

        return response()->download($file['path'], $file['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private function requireScope(Request $request): ProviderBillingViewScope|JsonResponse
    {
        $scope = $this->authorizer->viewScopeFor($request->user());
        if ($scope === null || $scope->isEmpty()) {
            return $this->json(ProviderBillingAuthorizer::ERR_FORBIDDEN, 403);
        }

        return $scope;
    }

    /**
     * @return array<string,mixed>
     */
    private function filters(Request $request, ProviderBillingViewScope $scope): array
    {
        $rawDate = $request->query('date');
        $month = $request->query('month');
        $days = [];

        if ($rawDate !== null || ! $request->query->has('month')) {
            $date = $this->calendarDate($rawDate ?? ProviderBillingBusinessTime::day(now())->toDateString());
            if ($date instanceof JsonResponse) {
                throw new InvalidArgumentException('invalid_date');
            }
            $month = $date->format('Y-m');
            $days = [$date->toDateString()];
        }

        return [
            'month' => $month,
            'paid_on_dates' => $days,
            'date' => $request->query('date'),
            'billing_account' => $request->query('billing_account'),
            'amount' => $request->query('amount'),
            'operation_type' => $request->query('operation_type'),
            'search' => $request->query('search'),
            'match_state' => $request->query('match_state'),
            'scope' => $scope,
            'settlement_status' => $request->query('settlement_status'),
        ];
    }

    private function showsAmeen(User $user): bool
    {
        return app(PlatformPermissionService::class)->allows($user, PlatformPermissionService::ACCOUNTS_SENSITIVE_VIEW);
    }

    private function perPage(Request $request): int
    {
        $requested = $request->query('per_page');

        return in_array($requested, ['20', '50', '100'], true) ? (int) $requested : 50;
    }

    private function calendarDate(mixed $raw): CarbonImmutable|JsonResponse
    {
        if (! is_string($raw) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            return $this->json('invalid_date', 422);
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', $raw);

        return ($date instanceof CarbonImmutable && $date->format('Y-m-d') === $raw)
            ? $date->startOfDay()
            : $this->json('invalid_date', 422);
    }

    private function json(string $code, int $status): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $status === 403 ? 'Forbidden' : 'Validation error',
        ], $status);
    }
}
