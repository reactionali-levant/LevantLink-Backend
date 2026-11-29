<?php

declare(strict_types=1);

namespace App\Support\Billing;

use InvalidArgumentException;

/**
 * A supplier amount: a whole number of US dollars.
 *
 * ## The wire contract is integer syntax
 *
 * `115`, `1`, `999`. Not `115.5`, and deliberately not `115.00` either.
 *
 * ## Storage keeps two decimal places
 *
 * `provider_billing_entries.amount_usd` stays `DECIMAL(12,2)` and stores
 * `115.00`. Reads therefore keep returning `"115.00"`.
 *
 * ## No floats, ever
 *
 * Parsing is string arithmetic after a digit-only regex.
 */
final readonly class UsdAmount
{
    public const ERR_INVALID = 'invalid_amount_usd';

    private const PATTERN = '/^\d{1,6}$/';

    private function __construct(public int $dollars) {}

    /**
     * @throws InvalidArgumentException ERR_INVALID
     */
    public static function parse(mixed $raw, ?int $maxDollars = null): self
    {
        return self::tryParse($raw, $maxDollars) ?? throw new InvalidArgumentException(self::ERR_INVALID);
    }

    public static function tryParse(mixed $raw, ?int $maxDollars = null): ?self
    {
        if (is_int($raw)) {
            $raw = (string) $raw;
        }
        if (! is_string($raw) || preg_match(self::PATTERN, $raw) !== 1) {
            return null;
        }

        $dollars = (int) $raw;
        $max = $maxDollars ?? (int) config('billing.provider_billing.amount_max_dollars', 999999);

        if ($dollars < 1 || $dollars > $max) {
            return null;
        }

        return new self($dollars);
    }

    /** The shape the column stores and every read returns: `115.00`. */
    public function forStorage(): string
    {
        return $this->dollars.'.00';
    }

    public function cents(): int
    {
        return $this->dollars * 100;
    }
}
