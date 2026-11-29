<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use App\Models\User\User;
use App\Services\ProviderBilling\ProviderBillingAttention;
use App\Services\ProviderBilling\ProviderBillingAuthorizer;
use App\Services\ProviderBilling\ProviderBillingCycleCorrectionService;
use App\Services\ProviderBilling\ProviderBillingLedger;
use App\Support\Audit\AuditLogger;
use App\Support\Billing\BillingCycle;
use App\Support\Billing\BillingCycleReasonText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Supplier review queue and cycle recheck.
 */
final class ProviderBillingReviewController extends Controller
{
    public function __construct(
        private readonly ProviderBillingAuthorizer $authorizer,
        private readonly ProviderBillingLedger $ledger,
        private readonly ProviderBillingCycleCorrectionService $corrections,
        private readonly ProviderBillingAttention $attention,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $scope = $this->authorizer->viewScopeFor($user);
        if ($scope === null || $scope->isEmpty()) {
            return $this->denied($user, 'review.list');
        }

        $page = ProviderBillingAttention::narrowToSupplierActionable(
            $this->ledger->scopeQuery($scope)->current(),
        )
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        $entries = $page->items();
        $reasons = $this->attention->forMany($entries);

        return response()->json([
            'entries' => array_map(
                fn ($entry): array => $this->reviewRow($entry, $reasons[(int) $entry->id] ?? null),
                $entries,
            ),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    public function cycleProposal(Request $request, string $entry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $row = $this->authorizer->entryInScopeFor($user, $entry, $this->ledger);
        if ($row === null) {
            return $this->json('provider_billing_entry_not_found', 404);
        }

        return response()->json([
            'proposal' => $this->corrections->propose(
                $row,
                $request->input('provider_current_cycle'),
            ),
        ]);
    }

    public function cycleCorrection(Request $request, string $entry): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $row = $this->authorizer->entryInScopeFor($user, $entry, $this->ledger);
        if ($row === null) {
            return $this->json('provider_billing_entry_not_found', 404);
        }

        if (! $this->authorizer->mayCorrect($user)) {
            return $this->denied($user, 'entry.cycle_corrected');
        }

        $expected = $request->input('expected');

        try {
            $corrected = $this->corrections->apply(
                $user,
                $row,
                $request->input('provider_current_cycle'),
                is_array($expected) ? $expected : [],
            );
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), match ($e->getMessage()) {
                ProviderBillingCycleCorrectionService::ERR_UNRESOLVED,
                ProviderBillingCycleCorrectionService::ERR_INCOMPLETE_EXPECTED => 422,
                default => 409,
            });
        }

        return response()->json(['entry' => $this->reviewRow($corrected, null)]);
    }

    private function perPage(Request $request): int
    {
        $requested = $request->input('per_page');

        return in_array($requested, ['20', '50', '100', 20, 50, 100], true)
            ? (int) $requested
            : 50;
    }

    /**
     * @param  list<string>|null  $reasons
     * @return array<string,mixed>
     */
    private function reviewRow($entry, ?array $reasons): array
    {
        $reasons ??= $this->attention->forMany([$entry])[(int) $entry->id] ?? [];

        return [
            'entry_id' => $entry->public_id,
            'acc' => $entry->acc_snapshot,
            'amount_usd' => $entry->amount_usd,
            'billing_account' => $entry->billing_account,
            'operation_type' => $entry->operation_type,
            'recorded_at' => $entry->recorded_at?->toIso8601String(),
            'billing_period_month' => $entry->billing_period_month,
            'billing_due_date' => $entry->billing_due_date?->toDateString(),
            'billing_period_state' => $entry->billing_period_state,
            'billing_period_source' => $entry->billing_period_source,
            'review_reasons' => $reasons,
            'review_reason_texts' => ProviderBillingAttention::texts($entry, $reasons, ProviderBillingAttention::AUDIENCE_SUPPLIER),
            'billing_period_reason_text' => $entry->billing_period_state === BillingCycle::UNRESOLVED
                ? BillingCycleReasonText::arabic($entry->billing_period_reason)
                : null,
        ];
    }

    private function denied(User $user, string $what): JsonResponse
    {
        $this->audit->denied('accounts', 'provider_billing.'.$what, $user, []);

        return $this->json('forbidden', 403);
    }

    private function json(string $code, int $status): JsonResponse
    {
        return response()->json([
            'code' => $code,
            'message' => $status === 403 ? 'Forbidden' : 'Validation error',
        ], $status);
    }
}
