<?php

namespace App\Services\Supplier;

use App\Models\Supplier\SupplierBill;
use App\Support\BillingAccountKey;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Legacy supplier-bill mailbox minting.
 *
 * Uses {@see BillingAccountKey::CAPACITY} (75) and day-28 clamp via
 * {@see BillingAccountKey::dayFromDate}. Occupancy here is supplier_bills for
 * the calendar day — distinct from device-account occupancy; both share the
 * same ceiling and grammar. See docs/MAILBOX_OCCUPANCY.md.
 */
class BillingMailboxAssigner
{
    /**
     * Hold the billing day until the surrounding transaction has committed.
     */
    public function acquire(string $date): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $locked = DB::selectOne(
            'SELECT GET_LOCK(?, 10) AS acquired',
            [$this->lockName($date)]
        );

        if ((int) ($locked->acquired ?? 0) !== 1) {
            throw new RuntimeException('تعذر حجز حساب الفوترة، حاول مرة أخرى');
        }
    }

    public function release(string $date): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::select('SELECT RELEASE_LOCK(?)', [$this->lockName($date)]);
    }

    /**
     * @return array{billing_account:?string,count:int,remaining:int,capacity:int}
     */
    public function status(string $date): array
    {
        $counts = $this->countsForDate($date);
        $next = BillingAccountKey::firstWithRoom(
            BillingAccountKey::dayFromDate($date),
            $counts
        );
        $count = $next ? ($counts[$next->value] ?? 0) : BillingAccountKey::CAPACITY;

        return [
            'billing_account' => $next?->value,
            'count' => $count,
            'remaining' => $next ? BillingAccountKey::CAPACITY - $count : 0,
            'capacity' => BillingAccountKey::CAPACITY,
        ];
    }

    public function nextMailbox(string $date): string
    {
        $next = BillingAccountKey::firstWithRoom(
            BillingAccountKey::dayFromDate($date),
            $this->countsForDate($date, lock: true)
        );

        if ($next === null) {
            throw new RuntimeException('امتلأت حسابات الفوترة لهذا اليوم');
        }

        return $next->value;
    }

    /**
     * @return array<string,int>
     */
    private function countsForDate(string $date, bool $lock = false): array
    {
        $query = SupplierBill::query()
            ->whereDate('created_at', $date);

        if ($lock) {
            $query->lockForUpdate();
        }

        $counts = [];
        foreach ($query->get(['billing_account']) as $bill) {
            $key = BillingAccountKey::tryParse($bill->billing_account);
            if ($key === null) {
                continue;
            }
            $counts[$key->value] = ($counts[$key->value] ?? 0) + 1;
        }

        return $counts;
    }

    private function lockName(string $date): string
    {
        return 'supplier-billing-'.BillingAccountKey::dayFromDate($date);
    }
}
