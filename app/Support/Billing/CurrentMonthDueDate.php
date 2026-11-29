<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;

/**
 * `payment_due_date`: the provider's billing day, in the CURRENT calendar month.
 */
final readonly class CurrentMonthDueDate
{
    /** `Y-m-d`, or null for a day that is not 1–31. */
    public static function for(mixed $billingDay, CarbonImmutable $now): ?string
    {
        if (is_string($billingDay) && preg_match('/^\d{1,2}$/', trim($billingDay)) === 1) {
            $billingDay = (int) trim($billingDay);
        }
        if (! is_int($billingDay) || $billingDay < 1 || $billingDay > 31) {
            return null;
        }

        $today = $now->setTimezone((string) config('app.timezone'));
        $lastDay = (int) $today->endOfMonth()->format('j');

        return sprintf('%04d-%02d-%02d', (int) $today->format('Y'), (int) $today->format('n'), min($billingDay, $lastDay));
    }
}
