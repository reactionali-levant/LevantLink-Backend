<?php

namespace App\Services\Device;

use App\Models\Device\BillingAccountReservation;
use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use App\Support\Billing\MailboxOccupancy;
use App\Support\BillingAccountKey;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Allocates billing mailboxes for device accounts.
 *
 * Capacity and day-28 clamp come from {@see BillingAccountKey} only —
 * see docs/MAILBOX_OCCUPANCY.md.
 */
class DeviceAccountMailboxAllocator
{
    /** @deprecated Use BillingAccountKey::CAPACITY — kept for response payloads. */
    public const CAPACITY = BillingAccountKey::CAPACITY;

    public const TTL_MINUTES = 10;

    public const OUTCOME_RESERVED = 'reserved';

    public const OUTCOME_ALREADY_ASSIGNED = 'already_assigned';

    public const OUTCOME_COMMITTED = 'committed';

    public const OUTCOME_RELEASED = 'released';

    public function reserve(User $actor, DeviceAccount $account, mixed $rawDay): array
    {
        $day = BillingAccountKey::normalizeDay($rawDay);
        if ($day === null) {
            throw new InvalidArgumentException('يوم الفوترة غير صالح');
        }

        DB::table('billing_allocation_locks')->insertOrIgnore(['billing_day' => $day]);

        return DB::transaction(function () use ($actor, $account, $day) {
            DB::table('billing_allocation_locks')->where('billing_day', $day)->lockForUpdate()->first();
            $this->settleLapsed($day, (int) $account->id);

            $fresh = DeviceAccount::query()->whereKey($account->id)->lockForUpdate()->firstOrFail();
            $previous = trim((string) $fresh->billing_account);

            $held = BillingAccountReservation::query()
                ->where('device_account_id', $fresh->id)
                ->holding()
                ->first();

            if ($held !== null && ($held->billing_day !== $day
                || (trim((string) $held->previous_billing_account) !== $previous && $previous !== $held->billing_account))) {
                throw new InvalidArgumentException('تغير حساب الفوترة أثناء الحجز');
            }

            $existing = $this->existingAssignment($fresh, $day);
            if ($existing !== null) {
                return $existing;
            }

            if ($held !== null) {
                if ((int) $held->user_id !== (int) $actor->id) {
                    throw new InvalidArgumentException('reservation_conflict');
                }

                return $this->present($held, self::OUTCOME_RESERVED);
            }

            $key = $this->firstAvailable($day);
            $reservation = BillingAccountReservation::query()->create([
                'public_id' => (string) Str::ulid(),
                'billing_account' => $key->value,
                'billing_day' => $day,
                'previous_billing_account' => $previous === '' ? null : $previous,
                'device_account_id' => $fresh->id,
                'user_id' => $actor->id,
                'status' => BillingAccountReservation::STATUS_ACTIVE,
                'active_slot' => 1,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);

            return $this->present($reservation, self::OUTCOME_RESERVED);
        });
    }

    public function commit(string $publicId): array
    {
        return DB::transaction(function () use ($publicId) {
            $held = BillingAccountReservation::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if ($held === null) {
                throw new InvalidArgumentException('الحجز غير موجود');
            }

            $account = DeviceAccount::query()->whereKey($held->device_account_id)->lockForUpdate()->firstOrFail();
            $current = trim((string) $account->billing_account);

            if ($held->status === BillingAccountReservation::STATUS_COMMITTED) {
                if ($current === $held->billing_account) {
                    return $this->present($held, self::OUTCOME_COMMITTED);
                }
                throw new InvalidArgumentException('تغير حساب الفوترة أثناء الحجز');
            }

            if ($held->status !== BillingAccountReservation::STATUS_ACTIVE || $held->active_slot === null) {
                throw new InvalidArgumentException('الحجز لم يعد فعالاً');
            }
            if ($held->hasLapsed()) {
                throw new InvalidArgumentException('انتهت صلاحية الحجز');
            }

            if ($current !== trim((string) $held->previous_billing_account) && $current !== $held->billing_account) {
                throw new InvalidArgumentException('تغير حساب الفوترة أثناء الحجز');
            }

            $account->update(['billing_account' => $held->billing_account]);
            $held->forceFill([
                'status' => BillingAccountReservation::STATUS_COMMITTED,
                'active_slot' => null,
                'committed_at' => now(),
            ])->save();

            return $this->present($held->fresh(), self::OUTCOME_COMMITTED);
        });
    }

    public function release(string $publicId): array
    {
        return DB::transaction(function () use ($publicId) {
            $held = BillingAccountReservation::query()
                ->where('public_id', $publicId)
                ->lockForUpdate()
                ->first();

            if ($held === null) {
                throw new InvalidArgumentException('الحجز غير موجود');
            }

            if ($held->active_slot === null) {
                return $this->present($held, self::OUTCOME_RELEASED);
            }

            $held->forceFill([
                'status' => $held->hasLapsed()
                    ? BillingAccountReservation::STATUS_EXPIRED
                    : BillingAccountReservation::STATUS_RELEASED,
                'active_slot' => null,
            ])->save();

            return $this->present($held, self::OUTCOME_RELEASED);
        });
    }

    private function existingAssignment(DeviceAccount $account, int $day): ?array
    {
        $stored = trim((string) $account->billing_account);
        if ($stored === '') {
            return null;
        }

        $key = BillingAccountKey::tryParse($stored);
        if ($key !== null && ! $key->servesBillingDay($day)) {
            return null;
        }

        return [
            'outcome' => self::OUTCOME_ALREADY_ASSIGNED,
            'reservation_id' => null,
            'billing_account' => $key?->value ?? $stored,
            'billing_day' => $day,
            'expires_at' => null,
            'capacity' => self::CAPACITY,
        ];
    }

    private function firstAvailable(int $day): BillingAccountKey
    {
        return MailboxOccupancy::firstWithRoom($day, BillingAccountKey::CAPACITY)
            ?? throw new InvalidArgumentException('امتلأت حسابات الفوترة لهذا اليوم');
    }

    private function settleLapsed(int $day, int $accountId): void
    {
        BillingAccountReservation::query()
            ->where('active_slot', 1)
            ->where('expires_at', '<=', now())
            ->where(function ($query) use ($day, $accountId) {
                $query->where('billing_day', $day)->orWhere('device_account_id', $accountId);
            })
            ->update([
                'status' => BillingAccountReservation::STATUS_EXPIRED,
                'active_slot' => null,
            ]);
    }

    private function present(BillingAccountReservation $reservation, string $outcome): array
    {
        return [
            'outcome' => $outcome,
            'reservation_id' => $reservation->public_id,
            'billing_account' => $reservation->billing_account,
            'billing_day' => $reservation->billing_day,
            'expires_at' => $reservation->expires_at?->toIso8601String(),
            'capacity' => self::CAPACITY,
        ];
    }
}
