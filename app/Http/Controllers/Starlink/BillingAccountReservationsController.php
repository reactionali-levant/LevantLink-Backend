<?php

declare(strict_types=1);

namespace App\Http\Controllers\Starlink;

use App\Http\Controllers\Controller;
use App\Models\Device\BillingAccountReservation;
use App\Models\User\User;
use App\Services\Accounts\BillingReservationTarget;
use App\Services\Device\BillingAllocationVerifier;
use App\Services\Device\DeviceAccountMailboxAllocator;
use App\Support\BillingAccountKey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

final class BillingAccountReservationsController extends Controller
{
    private const RELEASE_DEFAULT = 'extension_release';

    private const TARGET_RULES = [
        'dish_serial_number' => ['nullable', 'string', 'max:64'],
        'kit_number' => ['nullable', 'string', 'max:64'],
        'user_terminal_id' => ['nullable', 'string', 'max:64'],
        'alias_evidence' => ['nullable', 'array', 'max:10'],
        'alias_evidence.*.source' => ['required', 'string', 'regex:/^[a-z_]{1,32}$/'],
        'alias_evidence.*.email' => ['required', 'string', 'max:254'],
    ];

    /** @var list<string> */
    private const RELEASE_REASONS = [
        self::RELEASE_DEFAULT,
        'keep_starlink_mailbox',
        'provider_write_failed',
    ];

    public function __construct(
        private readonly DeviceAccountMailboxAllocator $allocator,
        private readonly BillingReservationTarget $targets,
    ) {}

    public function store(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user === null || $user->isDisabled() || ! $user->can('starlink-operations.use')) {
            return $this->json('forbidden', 403, 'Forbidden');
        }

        $data = $request->validate([
            ...self::TARGET_RULES,
            'billing_day' => ['required', 'integer', 'min:1', 'max:31'],
            'account_reference_id' => ['nullable', 'string', 'max:64'],
        ]);

        foreach (['billing_account', 'mailbox', 'device_account_id', 'account_number'] as $forbidden) {
            if ($request->has($forbidden)) {
                return response()->json([
                    'code' => 'validation_error',
                    'message' => 'Validation error',
                    'errors' => [$forbidden => ['Not client selectable']],
                ], 422);
            }
        }

        if (! is_array($data['alias_evidence'] ?? null)
            && empty($data['dish_serial_number']) && empty($data['kit_number']) && empty($data['user_terminal_id'])) {
            return $this->json('validation_error', 422, 'Device identity is required.');
        }

        $account = $this->targets->resolve($data);
        if (is_string($account)) {
            return match ($account) {
                'identity_conflict' => $this->json($account, 409, 'The device identifiers disagree about which account this is.'),
                'device_registered_elsewhere' => $this->json($account, 409, 'This device is registered on another account. No billing mailbox was reserved.'),
                'alias_ambiguous' => $this->json($account, 409, 'The signed-in logins name more than one account.'),
                'alias_missing' => $this->json($account, 422, 'No company login was found for this Starlink account.'),
                default => $this->json('account_not_matched', 404, 'No matching account.'),
            };
        }

        try {
            $allocation = $this->allocator->reserve($user, $account, $data['billing_day']);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422, 'Validation error');
        }

        $mailbox = BillingAccountKey::tryParse($allocation['billing_account'] ?? null);

        return response()->json([
            'outcome' => $allocation['outcome'],
            'reservation_id' => $allocation['reservation_id'],
            'billing_account' => $allocation['billing_account'],
            'billing_email' => $mailbox?->email((string) config('billing.mailbox_email_domain')),
            'expires_at' => $allocation['expires_at'],
            'capacity' => $allocation['capacity'] ?? DeviceAccountMailboxAllocator::CAPACITY,
        ], ($allocation['outcome'] ?? '') === DeviceAccountMailboxAllocator::OUTCOME_RESERVED ? 201 : 200);
    }

    public function verify(Request $request, BillingAllocationVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            ...self::TARGET_RULES,
            'billing_day' => ['required', 'integer', 'min:1', 'max:31'],
            'expected_billing_email' => ['required', 'email', 'max:254'],
            'expected_outcome' => ['required', 'in:reserved,already_assigned'],
            'reservation_id' => ['required_if:expected_outcome,reserved', 'prohibited_if:expected_outcome,already_assigned', 'nullable', 'string', 'max:64'],
        ]);
        $account = $this->targets->resolve($data);

        try {
            if (is_string($account)) {
                throw new InvalidArgumentException($account);
            }

            return response()->json($verifier->verify($request->user(), $account, $data));
        } catch (InvalidArgumentException $exception) {
            $code = $exception->getMessage();
            $status = match ($code) {
                'account_not_matched', 'reservation_not_found' => 404,
                'alias_missing' => 422,
                default => 409,
            };

            return $this->json($code, $status, 'Billing allocation could not be verified.');
        }
    }

    public function commit(Request $request, string $reservation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user === null || $user->isDisabled() || ! $user->can('starlink-operations.use')) {
            return $this->json('forbidden', 403, 'Forbidden');
        }

        $held = $this->reservationFor($user, $reservation);
        if ($held === null) {
            return $this->json('reservation_not_found', 404, 'Reservation not found');
        }

        try {
            $result = $this->allocator->commit($held->public_id);
        } catch (InvalidArgumentException $e) {
            return $this->json($e->getMessage(), 422, 'Validation error');
        }

        return response()->json([
            'outcome' => 'committed',
            'billing_account' => $result['billing_account'] ?? $held->billing_account,
        ]);
    }

    public function destroy(Request $request, string $reservation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if ($user === null || $user->isDisabled() || ! $user->can('starlink-operations.use')) {
            return $this->json('forbidden', 403, 'Forbidden');
        }

        $reason = $request->query('reason', self::RELEASE_DEFAULT);
        if (! is_string($reason) || ! in_array($reason, self::RELEASE_REASONS, true)) {
            return response()->json([
                'code' => 'validation_error',
                'message' => 'Validation error',
                'errors' => ['reason' => ['Not a recognised release reason.']],
            ], 422);
        }

        $held = $this->reservationFor($user, $reservation);
        if ($held === null) {
            return $this->json('reservation_not_found', 404, 'Reservation not found');
        }

        $this->allocator->release($held->public_id);

        return response()->json(['outcome' => 'released']);
    }

    private function reservationFor(User $user, string $publicId): ?BillingAccountReservation
    {
        return BillingAccountReservation::query()
            ->where('public_id', $publicId)
            ->where('user_id', $user->id)
            ->whereHas('deviceAccount')
            ->first();
    }

    private function json(string $code, int $status, string $message): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message], $status);
    }
}
