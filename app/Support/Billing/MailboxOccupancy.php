<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Models\Device\BillingAccountReservation;
use App\Models\Device\DeviceAccount;
use App\Support\BillingAccountKey;

/**
 * Shared occupancy counts for a billing-day family.
 *
 * Ceiling and day clamp live only on {@see BillingAccountKey}. Callers must
 * never hard-code 75 or fold days 29–31 themselves — see docs/MAILBOX_OCCUPANCY.md.
 */
final class MailboxOccupancy
{
    /**
     * @return array<string, array{accounts: int, reservations: int, total: int}>
     */
    public static function forDay(int $day): array
    {
        $out = [];
        $terms = BillingAccountKey::familyMatchTerms($day);

        $accounts = DeviceAccount::query()
            ->where(function ($query) use ($terms) {
                $query->whereIn('billing_account', $terms['exact']);
                foreach ($terms['prefixes'] as $prefix) {
                    $query->orWhere('billing_account', 'like', $prefix.'%');
                }
            })
            ->selectRaw('billing_account, COUNT(*) as aggregate')
            ->groupBy('billing_account')
            ->pluck('aggregate', 'billing_account');

        foreach ($accounts as $stored => $count) {
            $key = BillingAccountKey::tryParse((string) $stored);
            if ($key === null) {
                continue;
            }
            $out[$key->value]['accounts'] = ($out[$key->value]['accounts'] ?? 0) + (int) $count;
        }

        $reservations = BillingAccountReservation::query()
            ->where('billing_day', $day)
            ->holding()
            ->whereHas('deviceAccount')
            ->selectRaw('billing_account, COUNT(*) as aggregate')
            ->groupBy('billing_account')
            ->pluck('aggregate', 'billing_account');

        foreach ($reservations as $stored => $count) {
            $key = BillingAccountKey::tryParse((string) $stored);
            if ($key === null) {
                continue;
            }
            $out[$key->value]['reservations'] = ($out[$key->value]['reservations'] ?? 0) + (int) $count;
        }

        foreach ($out as $mailbox => $counts) {
            $accountsCount = (int) ($counts['accounts'] ?? 0);
            $reservationsCount = (int) ($counts['reservations'] ?? 0);
            $out[$mailbox] = [
                'accounts' => $accountsCount,
                'reservations' => $reservationsCount,
                'total' => $accountsCount + $reservationsCount,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, array{accounts?: int, reservations?: int, total?: int}>  $occupancy
     */
    public static function hasRoom(array $occupancy, string $mailbox, int $capacity = BillingAccountKey::CAPACITY): bool
    {
        $counts = $occupancy[$mailbox] ?? [];
        $total = $counts['total']
            ?? (((int) ($counts['accounts'] ?? 0)) + ((int) ($counts['reservations'] ?? 0)));

        return $capacity > $total;
    }

    public static function firstWithRoom(int $day, int $capacity = BillingAccountKey::CAPACITY): ?BillingAccountKey
    {
        $occupancy = self::forDay($day);

        foreach (BillingAccountKey::candidatesForDay($day) as $candidate) {
            if (self::hasRoom($occupancy, $candidate->value, $capacity)) {
                return $candidate;
            }
        }

        return null;
    }
}
