<?php

declare(strict_types=1);

namespace App\Services\Device;

use App\Models\Device\BillingAccountReservation;
use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use App\Support\BillingAccountKey;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** A point-in-time comparison, not a lease or permission for a future write.
 * Deliberately never calls reserve(): that settles expired holds and allocates.
 */
final readonly class BillingAllocationVerifier
{
    /** @return array<string,mixed> */
    public function verify(User $actor, DeviceAccount $account, array $input): array
    {
        // A read transaction keeps the account/hold observations together on
        // MySQL's repeatable-read snapshot. No row writes or lazy expiry here.
        return DB::transaction(function () use ($actor, $account, $input): array {
            $fresh = DeviceAccount::query()->find($account->getKey());
            if ($fresh === null) {
                throw new InvalidArgumentException('account_not_matched');
            }
            $day = BillingAccountKey::normalizeDay($input['billing_day']);
            $expected = strtolower(trim($input['expected_billing_email']));
            $domain = (string) config('billing.mailbox_email_domain');
            $current = trim((string) $fresh->billing_account);
            $outcome = $input['expected_outcome'];
            $held = null;
            // Include lapsed active_slot rows: unknown provider work must not
            // be silently legitimised just because its capacity TTL elapsed.
            $holds = BillingAccountReservation::query()
                ->where('device_account_id', $fresh->getKey())
                ->where('active_slot', 1)->get();

            if ($outcome === 'already_assigned') {
                $key = BillingAccountKey::tryParse($current);
                if ($holds->isNotEmpty() || $key === null || ! $key->servesBillingDay($day)
                    || $key->email($domain) !== $expected) {
                    throw new InvalidArgumentException('allocation_verification_failed');
                }
            } else {
                $held = BillingAccountReservation::query()->where('public_id', $input['reservation_id'])->first();
                // A different owner's/account's handle is indistinguishable
                // from an absent one; neither reveals the real target.
                if ($held === null || (int) $held->user_id !== (int) $actor->getKey()
                    || (int) $held->device_account_id !== (int) $fresh->getKey()) {
                    throw new InvalidArgumentException('reservation_not_found');
                }
                $key = BillingAccountKey::tryParse($held->billing_account);
                if ($key === null || ! $key->servesBillingDay($day) || $held->billing_day !== $day
                    || $key->email($domain) !== $expected
                    || $holds->contains(fn ($row): bool => $row->getKey() !== $held->getKey())) {
                    throw new InvalidArgumentException('allocation_verification_failed');
                }
                if ($held->status === BillingAccountReservation::STATUS_COMMITTED) {
                    if ($held->active_slot !== null || $current !== $held->billing_account) {
                        throw new InvalidArgumentException('allocation_verification_failed');
                    }
                } elseif ($held->status !== BillingAccountReservation::STATUS_ACTIVE || $held->active_slot !== 1
                    || ! $held->expires_at->isFuture()
                    || ($current !== trim((string) $held->previous_billing_account) && $current !== $held->billing_account)) {
                    throw new InvalidArgumentException('allocation_verification_failed');
                }
            }

            return [
                'verified' => true,
                'outcome' => $outcome,
                'billing_email' => $expected,
                'reservation_id' => $held?->public_id,
                'reservation_state' => $held?->status,
                'expires_at' => $held?->expires_at?->toIso8601String(),
            ];
        });
    }
}
