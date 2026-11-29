<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeZone;
use LogicException;

/**
 * The calendar the supplier's money is filed in: one IANA zone, Europe/Istanbul.
 *
 * Instants are still STORED as the application stores them; only the day an
 * instant belongs to is decided here.
 */
final class ProviderBillingBusinessTime
{
    public const CANONICAL = 'Europe/Istanbul';

    public static function zone(): string
    {
        $zone = (string) config('billing.provider_billing.business_timezone', self::CANONICAL);
        if (! in_array($zone, DateTimeZone::listIdentifiers(), true)) {
            throw new LogicException("billing.provider_billing.business_timezone [{$zone}] is not an IANA timezone");
        }

        return $zone;
    }

    /** The instant, on the business calendar. */
    public static function local(CarbonInterface $instant): CarbonImmutable
    {
        return CarbonImmutable::instance($instant)->setTimezone(self::zone());
    }

    /** The DAY an instant belongs to — midnight on the business calendar. */
    public static function day(CarbonInterface $instant): CarbonImmutable
    {
        return self::local($instant)->startOfDay();
    }

    /** `Y-m` of that day. */
    public static function month(CarbonInterface $instant): string
    {
        return self::local($instant)->format('Y-m');
    }

    /** The current business month, for a page that has to open on one. */
    public static function currentMonth(?CarbonInterface $now = null): string
    {
        return self::month($now ?? CarbonImmutable::now());
    }

    /**
     * An instant as the application stores it.
     *
     * Eloquent writes a Carbon's WALL CLOCK and drops its offset.
     */
    public static function forStorage(?CarbonInterface $instant): ?CarbonImmutable
    {
        return $instant === null ? null
            : CarbonImmutable::instance($instant)->setTimezone((string) config('app.timezone'));
    }

    /** An instant for display: ISO-8601 carrying the business offset. */
    public static function iso(?CarbonInterface $instant): ?string
    {
        return $instant === null ? null : self::local($instant)->toIso8601String();
    }
}
