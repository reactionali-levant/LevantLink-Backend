<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use App\Models\Operations\PlanChangeExecution;
use App\Models\User\User;
use App\Platform\Tokens\Services\PairingService;
use App\Services\Accounts\AccountIdentityMap;
use App\Services\Accounts\BillingReservationTarget;
use App\Services\Operations\ExtensionReportDelivery;
use App\Services\Operations\OperationEventRecorder;
use App\Services\Operations\PlanChangeExecutionService;
use App\Services\Operations\ProviderSyncWriter;
use App\Support\BillingAccountKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Starlink operations surface (Phase 3).
 */
final class OperationsController extends Controller
{
    public function __construct(
        private readonly AccountIdentityMap $identity,
        private readonly ProviderSyncWriter $sync,
        private readonly OperationEventRecorder $events,
        private readonly PlanChangeExecutionService $planChanges,
        private readonly BillingReservationTarget $targets,
        private readonly ExtensionReportDelivery $reports,
    ) {}

    public function capabilities(Request $request): JsonResponse
    {
        $eligible = $request->user()->checkPermissionTo('starlink-operations.use', 'api');
        $hasAbility = $request->attributes->get('sanctum_token')->can(PairingService::OPERATIONS_ABILITY);

        return response()->json([
            'ok' => true,
            'module' => 'operations',
            'phase' => 'live',
            'code_request' => true,
            'operations' => $eligible && $hasAbility,
            'operations_eligible' => $eligible,
            'reconnect_required' => $eligible && ! $hasAbility,
            'provider_sync' => ['mode' => 'live', 'snapshot_version' => ProviderSyncWriter::SNAPSHOT_VERSION],
            'ops_report' => ['full_telegram' => $this->reports->isConfigured()],
            'capabilities' => [
                'report' => true,
                'provider_sync' => true,
                'events' => true,
                'account_context' => true,
                'plan_change_executions' => true,
            ],
            'capacity' => BillingAccountKey::CAPACITY,
        ]);
    }

    public function captureProducts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'products' => ['required', 'array', 'max:32'],
            'products.*.product_id' => ['required', 'string', 'max:128', 'regex:/^[a-z]{2}-[a-z0-9][a-z0-9-]{0,124}$/'],
            'products.*.name' => ['nullable', 'string', 'max:255'],
            'products.*.description' => ['nullable', 'string', 'max:300'],
            'products.*.currency' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'products.*.data_amount_bytes' => ['nullable', 'integer', 'min:1', 'max:100000000000000'],
            'products.*.data_role' => ['nullable', 'in:base,recurring_block,top_up'],
        ]);
        $products = array_column($data['products'], null, 'product_id');
        DB::transaction(function () use ($products): void {
            foreach ($products as $id => $product) {
                $facts = array_intersect_key($product, array_flip([
                    'name', 'description', 'currency', 'data_amount_bytes', 'data_role',
                ]));
                $row = array_filter($facts, static fn ($value): bool => $value !== null) + [
                    'product_id' => $id,
                    'region_code' => strtoupper(substr($id, 0, 2)),
                    'last_seen_at' => now(),
                ];
                DB::table('starlink_provider_products')->upsert([$row], ['product_id'], array_keys($row));
            }
        }, 3);

        return response()->json(['captured' => count($products)]);
    }

    public function report(Request $request): JsonResponse
    {
        if ($request->hasAny(['chat_id', 'thread_id', 'message_thread_id', 'bot_token', 'destination'])) {
            return response()->json(['code' => 'destination_not_client_selectable'], 422);
        }
        if ($request->has('message')) {
            return $this->deliverReport($request);
        }

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'operation' => ['sometimes', 'string', 'max:64'],
            'acc_number' => ['sometimes', 'string', 'max:64'],
            'serial_number' => ['sometimes', 'string', 'max:64'],
            'payload' => ['sometimes', 'array'],
            'event_id' => ['sometimes', 'string', 'max:64'],
        ]);

        try {
            $result = $this->events->append($user, array_merge($data, [
                'operation' => $data['operation'] ?? 'ops.report',
                'source' => 'extension',
            ]));
        } catch (InvalidArgumentException $exception) {
            return response()->json(['code' => $exception->getMessage()], 409);
        }

        return response()->json([
            'ok' => true,
            'module' => 'operations',
            'action' => 'report',
            'implemented' => true,
            ...$result,
        ], $result['recorded'] ? 201 : 200);
    }

    private function deliverReport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:3900'],
            'dish_serial_number' => ['nullable', 'string', 'max:64'],
            'kit_number' => ['nullable', 'string', 'max:64'],
            'user_terminal_id' => ['nullable', 'string', 'max:64'],
        ]);
        $accountId = null;
        if (filled($data['dish_serial_number'] ?? null) || filled($data['kit_number'] ?? null)
            || filled($data['user_terminal_id'] ?? null)) {
            $account = $this->targets->resolve($data);
            if (is_string($account)) {
                return response()->json(['code' => $account], $account === 'identity_conflict' ? 409 : 404);
            }
            $accountId = $account->getKey();
        }
        if (! $this->reports->isConfigured()) {
            return response()->json(['code' => 'ops_report_not_configured'], 503);
        }

        $messageId = $this->reports->send($data['message']);
        Log::info('starlink.extension.report', [
            'user_id' => $request->user()->getAuthIdentifier(),
            'device_account_id' => $accountId,
            'message_id' => $messageId,
        ]);
        if ($messageId === null) {
            return response()->json(['code' => 'ops_report_delivery_failed'], 502);
        }

        return response()->json(['outcome' => 'sent', 'message_id' => $messageId]);
    }

    public function providerSync(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $snapshot = $request->validate([
            'acc_number' => ['sometimes', 'string', 'max:64'],
            'serial_number' => ['sometimes', 'string', 'max:64'],
            'dish_serial_number' => ['sometimes', 'string', 'max:64'],
            'billing_account' => ['sometimes', 'nullable', 'string', 'max:32'],
            'payment_due_date' => ['sometimes', 'nullable', 'string', 'max:32'],
            'payment_date' => ['sometimes', 'nullable'],
            'account' => ['sometimes', 'array'],
            'account.acc_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'account.provider_account_reference' => ['sometimes', 'nullable', 'string', 'max:64'],
            'service_line' => ['sometimes', 'nullable', 'array'],
            'service_line.account_reference_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'service_line.terminal' => ['sometimes', 'nullable', 'array'],
            'service_line.terminal.dish_serial_number' => ['sometimes', 'nullable', 'string', 'max:64'],
            'service_line.terminal.kit_number' => ['nullable', 'string', 'max:64'],
            'service_line.terminal.user_terminal_id' => ['nullable', 'string', 'max:64'],
            'alias_evidence' => ['sometimes', 'array', 'max:10'],
            'alias_evidence.*.email' => ['required', 'string', 'max:254'],
            'billing' => ['sometimes', 'nullable', 'array'],
            'billing.next_due_date' => ['nullable', 'date'],
            'billing.billing_day_of_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'billing.account_reference' => ['nullable', 'string', 'max:64'],
            'client_operation_id' => ['sometimes', 'uuid'],
            'snapshot_version' => ['sometimes', 'required', 'integer'],
            'observed_at' => ['sometimes'],
            'financial_status' => ['sometimes'], // accepted then ignored
        ]);

        if (isset($snapshot['snapshot_version']) && (int) $snapshot['snapshot_version'] !== ProviderSyncWriter::SNAPSHOT_VERSION) {
            return response()->json(['code' => 'provider_sync_snapshot_unsupported'], 422);
        }

        try {
            $result = $this->sync->apply($user, $snapshot);
        } catch (InvalidArgumentException $e) {
            $code = $e->getMessage();
            $status = match ($code) {
                'alias_missing' => 422,
                'account_identifier_conflict', 'alias_ambiguous', 'identity_conflict',
                'device_registered_elsewhere', 'provider_sync_operation_reused' => 409,
                default => 404,
            };

            return response()->json([
                'ok' => false,
                'code' => $code,
                'message' => 'Provider sync could not complete.',
            ], $status);
        }

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'module' => 'operations',
            'action' => 'provider-sync',
            ...$result,
        ]);
    }

    public function events(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'event_id' => ['sometimes', 'string', 'max:64'],
            'event_uuid' => ['sometimes', 'string', 'max:64'],
            'operation' => ['required', 'string', 'max:64'],
            'acc_number' => ['sometimes', 'string', 'max:64'],
            'serial_number' => ['sometimes', 'string', 'max:64'],
            'payload' => ['sometimes', 'array'],
            'source' => ['sometimes', 'string', 'max:32'],
            'device' => ['nullable', 'array'],
            'device.dish_serial_number' => ['nullable', 'string', 'max:64'],
            'provider_account_reference' => ['nullable', 'string', 'max:64'],
            'correlation_id' => ['nullable', 'uuid'],
            'client_occurred_at' => ['nullable', 'date'],
            'service_line_id' => ['nullable', 'string', 'max:64'],
            'product_id' => ['nullable', 'string', 'max:128'],
            'result' => ['nullable', 'in:success,failure,verification_unknown'],
            'previous_value' => ['nullable', 'string', 'max:120'],
            'new_value' => ['nullable', 'string', 'max:120'],
            'error_code' => ['nullable', 'string', 'max:64'],
            'details' => ['nullable', 'array'],
        ]);
        $data['acc_number'] ??= $data['provider_account_reference'] ?? null;
        $data['serial_number'] ??= $data['device']['dish_serial_number'] ?? null;

        try {
            $result = $this->events->append($user, $data);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['code' => $exception->getMessage()], 409);
        }

        return response()->json([
            'ok' => true,
            'implemented' => true,
            ...$result,
        ], $result['recorded'] ? 201 : 200);
    }

    public function accountContext(Request $request): JsonResponse
    {
        $data = $request->validate([
            'acc_number' => ['sometimes', 'string', 'max:64'],
            'serial_number' => ['sometimes', 'string', 'max:64'],
            'dish_serial_number' => ['sometimes', 'string', 'max:64'],
            'kit_number' => ['nullable', 'string', 'max:64'],
            'user_terminal_id' => ['nullable', 'string', 'max:64'],
            'account_reference_id' => ['nullable', 'string', 'max:64'],
            'alias_evidence' => ['sometimes', 'array', 'max:10'],
            'alias_evidence.*.email' => ['required', 'string', 'max:254'],
        ]);

        $acc = trim((string) ($data['acc_number'] ?? $data['account_reference_id'] ?? ''));
        $serial = trim((string) ($data['serial_number'] ?? $data['dish_serial_number'] ?? ''));

        if ($request->has('alias_evidence')) {
            $account = $this->targets->resolve($data);
            if (is_string($account)) {
                $status = match ($account) {
                    'account_not_matched' => 404,
                    'alias_missing' => 422,
                    default => 409,
                };

                return response()->json(['code' => $account], $status);
            }
            $storedRef = (string) $account->acc_number;
            $byReference = $acc === '' ? null : $this->identity->findByAccNumber($acc);
            if (($byReference !== null && ! $byReference->is($account))
                || ($acc !== '' && $storedRef !== '' && strcasecmp($acc, $storedRef) !== 0)) {
                return response()->json(['code' => 'account_identifier_conflict'], 409);
            }

            return response()->json([
                'ok' => true,
                'implemented' => true,
                'account' => $this->identity->presentSafe($account) + [
                    'details' => [
                        'payment_due_date' => $account->payment_due_date?->format('Y-m-d'),
                        'financial' => ['billing_account' => $account->billing_account],
                    ],
                ],
            ]);
        }

        $account = $acc !== '' ? $this->identity->findByAccNumber($acc) : null;
        if ($account === null && $serial !== '') {
            $account = $this->identity->findBySerialNumber($serial);
        }

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'account' => $this->identity->presentSafe($account),
        ], $account ? 200 : 404);
    }

    public function planChangeExecutions(Request $request): JsonResponse
    {
        if ($request->hasAny(['alias_evidence', 'subscription_reference_id', 'target_plan_id'])) {
            return response()->json(['code' => 'plan_change_unavailable'], 409);
        }

        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'request_reference' => ['sometimes', 'string', 'max:64'],
            'acc_number' => ['sometimes', 'string', 'max:64'],
            'serial_number' => ['sometimes', 'string', 'max:64'],
            'dish_serial_number' => ['sometimes', 'string', 'max:64'],
            'current_package' => ['sometimes', 'nullable', 'string', 'max:32'],
            'target_package' => ['sometimes', 'nullable', 'string', 'max:32'],
            'current_product_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'target_product_id' => ['sometimes', 'nullable', 'string', 'max:64'],
            'eligibility' => ['sometimes', 'array'],
            'command_revision' => ['sometimes'],
        ]);

        $execution = $this->planChanges->claim($user, $data);

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'execution' => $execution,
        ], 201);
    }

    public function planChangeResult(Request $request, PlanChangeExecution $execution): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'outcome' => ['required', 'string', 'max:32'],
            'details' => ['sometimes', 'array'],
            'details.http_status' => ['sometimes', 'integer'],
            'details.provider_error_codes' => ['sometimes', 'array'],
        ]);

        try {
            $reported = $this->planChanges->report($user, $execution, $data);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'code' => $e->getMessage(),
            ], $e->getMessage() === 'execution_not_claimable' ? 403 : 409);
        }

        return response()->json([
            'ok' => true,
            'implemented' => true,
            'execution' => $reported,
        ]);
    }
}
