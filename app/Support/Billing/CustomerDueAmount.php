<?php

declare(strict_types=1);

namespace App\Support\Billing;

/**
 * What LEVANT bills a classification for one supplier payment.
 *
 * Ported verbatim from st-helper business rules (55/65/120/130 tiers and
 * forSupplierRatio). Integer cents only — never floats.
 */
final readonly class CustomerDueAmount
{
    private const SUPPLIER_REDUCED_CENTS = 5500;

    private const ACCOUNT_REDUCED_CENTS = 6500;

    private const MARKUP_THRESHOLD_CENTS = 12000;

    private const DUE_REDUCED_CENTS = 6500;

    private const DUE_FLAT_CENTS = 13000;

    public const MAX_RATIO_MINOR = 100_000_000;

    private function __construct(public int $cents) {}

    /**
     * @param  string  $supplierAmountUsd  provider_billing_entries.amount_usd
     * @param  string|null  $accountFinancialValue  account commercial amount
     * @param  bool  $accountIsFree  required; free outranks every other branch
     */
    public static function forEntry(
        string $supplierAmountUsd,
        ?string $accountFinancialValue,
        bool $accountIsFree,
    ): self {
        if ($accountIsFree) {
            return new self(0);
        }

        $supplier = MoneyCents::fromDecimalString($supplierAmountUsd);

        if ($supplier === self::SUPPLIER_REDUCED_CENTS) {
            return new self(self::DUE_REDUCED_CENTS);
        }

        if ($supplier < self::SUPPLIER_REDUCED_CENTS && self::accountPricedAtSixtyFive($accountFinancialValue)) {
            return new self(self::DUE_REDUCED_CENTS);
        }

        if ($supplier < self::MARKUP_THRESHOLD_CENTS) {
            return new self(self::DUE_FLAT_CENTS);
        }

        return new self(self::markedUp($supplier));
    }

    /**
     * Supplier-ratio contract (owner-approved 2026-11-06):
     *
     *   free / A = 0 -> 0
     *   A < B        -> (A / B) × S, round half-up to whole dollars
     *   A = B        -> S
     *   A > B        -> S + 1.25 × (A − B)
     */
    public static function forSupplierRatio(
        int $supplierAmountCents,
        int $supplierBaselineCents,
        int $sellPriceCents,
        bool $accountIsFree,
    ): self {
        if ($accountIsFree) {
            return new self(0);
        }

        if ($supplierAmountCents === 0) {
            return new self(0);
        }

        if ($supplierBaselineCents <= 0 || $sellPriceCents < 0 || $supplierAmountCents < 0) {
            throw new \InvalidArgumentException('supplier_ratio_requires_positive_baseline');
        }

        if ($supplierAmountCents > self::MAX_RATIO_MINOR
            || $supplierBaselineCents > self::MAX_RATIO_MINOR
            || $sellPriceCents > self::MAX_RATIO_MINOR) {
            throw new \InvalidArgumentException('supplier_ratio_amount_exceeds_safe_bound');
        }

        $dollars = match (true) {
            $supplierAmountCents < $supplierBaselineCents => intdiv(
                2 * $supplierAmountCents * $sellPriceCents + 100 * $supplierBaselineCents,
                200 * $supplierBaselineCents,
            ),
            $supplierAmountCents === $supplierBaselineCents => intdiv(2 * $sellPriceCents + 100, 200),
            default => intdiv(8 * $sellPriceCents + 10 * ($supplierAmountCents - $supplierBaselineCents) + 400, 800),
        };

        return new self($dollars * 100);
    }

    public static function fromFrozenInvoiceItem(string $customerDueUsd): self
    {
        return new self(MoneyCents::fromDecimalString($customerDueUsd));
    }

    /** Frozen pre-markup contract for fingerprint compatibility. */
    public static function legacyContract(
        string $supplierAmountUsd,
        ?string $accountFinancialValue,
    ): self {
        $supplier = MoneyCents::fromDecimalString($supplierAmountUsd);

        if ($supplier === self::SUPPLIER_REDUCED_CENTS) {
            return new self(self::DUE_REDUCED_CENTS);
        }

        if ($supplier < self::SUPPLIER_REDUCED_CENTS && self::accountPricedAtSixtyFive($accountFinancialValue)) {
            return new self(self::DUE_REDUCED_CENTS);
        }

        return new self(self::DUE_FLAT_CENTS);
    }

    public static function repricedCents(
        string $supplierAmountUsd,
        ?string $accountFinancialValue,
    ): ?int {
        $current = self::forEntry($supplierAmountUsd, $accountFinancialValue, false)->cents;
        $legacy = self::legacyContract($supplierAmountUsd, $accountFinancialValue)->cents;

        return $current === $legacy ? null : $current;
    }

    public function toDecimalString(): string
    {
        return MoneyCents::toDecimalString($this->cents);
    }

    /** Cost plus 25%, half-up to nearest cent via ×5÷4. */
    private static function markedUp(int $cents): int
    {
        return intdiv($cents * 5 + 2, 4);
    }

    private static function accountPricedAtSixtyFive(?string $value): bool
    {
        if ($value === null) {
            return false;
        }

        return MoneyCents::fromDecimalString($value) === self::ACCOUNT_REDUCED_CENTS;
    }
}
