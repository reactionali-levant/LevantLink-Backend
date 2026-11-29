<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;

/**
 * تاريخ الاستحقاق — the day one billing cycle fell due.
 *
 * Composed from the cycle month and the account's billingDayOfMonth.
 * Provider max day is 28; 29–31 are refused rather than clamped here.
 */
final readonly class BillingDueDate
{
    public const PROVIDER_MAX_DAY = 28;

    public static function compose(string $month, mixed $day): ?CarbonImmutable
    {
        if (! ProviderBillingPeriod::isMonth($month)) {
            return null;
        }

        $dayOfMonth = self::day($day);
        if ($dayOfMonth === null) {
            return null;
        }

        $date = CarbonImmutable::createFromFormat('Y-m-d', sprintf('%s-%02d', $month, $dayOfMonth));

        return $date instanceof CarbonImmutable ? $date->startOfDay() : null;
    }

    public static function day(mixed $raw): ?int
    {
        if (is_int($raw)) {
            return self::inRange($raw);
        }

        if (is_string($raw) && preg_match('/^\d{1,2}$/', trim($raw)) === 1) {
            return self::inRange((int) trim($raw));
        }

        return null;
    }

    private static function inRange(int $day): ?int
    {
        return $day >= 1 && $day <= self::PROVIDER_MAX_DAY ? $day : null;
    }
}
