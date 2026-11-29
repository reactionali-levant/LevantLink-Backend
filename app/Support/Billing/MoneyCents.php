<?php

declare(strict_types=1);

namespace App\Support\Billing;

/**
 * Decimal money as an integer number of cents, converted by string surgery.
 *
 * Never `(float)` and never driver-dependent `SUM()` for ledger totals —
 * integer cents are exact on MySQL and SQLite alike.
 */
final readonly class MoneyCents
{
    /**
     * Cents from a stored decimal string such as `115.00`, `0.05` or `115`.
     */
    public static function fromDecimalString(?string $stored): int
    {
        if ($stored === null) {
            return 0;
        }

        $value = trim($stored);
        $negative = str_starts_with($value, '-');
        if ($negative || str_starts_with($value, '+')) {
            $value = substr($value, 1);
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        $whole = preg_replace('/\D/', '', $whole) ?? '';
        $fraction = preg_replace('/\D/', '', $fraction) ?? '';

        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);

        $cents = ((int) $whole) * 100 + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    /** The wire and display shape: `1150000` cents becomes `11500.00`. */
    public static function toDecimalString(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs = abs($cents);

        return $sign.intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }
}
