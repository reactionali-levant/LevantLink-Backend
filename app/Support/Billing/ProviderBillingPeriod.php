<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Which DAY and MONTH a supplier payment belongs to, and which invoice it names.
 *
 * `dueDate` says WHICH invoice was being paid. `paidOn` and `month` say WHEN
 * the payment happened. The month is always `Y-m` of `paidOn`.
 */
final readonly class ProviderBillingPeriod
{
    public const ERR_OUT_OF_WINDOW = 'invalid_billing_due_date';

    private const MONTHS_BACK = 18;

    private const MONTHS_FORWARD = 3;

    private function __construct(
        public CarbonImmutable $dueDate,
        public string $month,
        public CarbonImmutable $paidOn,
    ) {}

    /**
     * @throws InvalidArgumentException ERR_OUT_OF_WINDOW
     */
    public static function forCapture(string $rawDate, ?CarbonImmutable $now = null): self
    {
        $now = $now ?? CarbonImmutable::now();

        try {
            $due = CarbonImmutable::createFromFormat('Y-m-d', $rawDate);
        } catch (\Throwable) {
            throw new InvalidArgumentException(self::ERR_OUT_OF_WINDOW);
        }

        if ($due === false || $due->format('Y-m-d') !== $rawDate) {
            throw new InvalidArgumentException(self::ERR_OUT_OF_WINDOW);
        }

        $due = $due->startOfDay();

        if ($due->lessThan($now->subMonths(self::MONTHS_BACK)->startOfMonth())
            || $due->greaterThan($now->addMonths(self::MONTHS_FORWARD)->endOfMonth())) {
            throw new InvalidArgumentException(self::ERR_OUT_OF_WINDOW);
        }

        $paidOn = ProviderBillingBusinessTime::day($now);

        return new self($due, $paidOn->format('Y-m'), $paidOn);
    }

    public function onProviderPaymentDay(CarbonImmutable $paidAt): self
    {
        $paidOn = ProviderBillingBusinessTime::day($paidAt);

        return new self($this->dueDate, $paidOn->format('Y-m'), $paidOn);
    }

    public static function isMonth(string $candidate): bool
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $candidate) === 1;
    }
}
