<?php

declare(strict_types=1);

namespace App\Support\Billing;

use Carbon\CarbonImmutable;

/**
 * The billing cycle a supplier payment is FOR, and the evidence for it.
 */
final readonly class BillingCycle
{
    public const RESOLVED = 'resolved';

    public const UNRESOLVED = 'unresolved';

    public const REASON_EVIDENCE_ABSENT = 'cycle_evidence_absent';

    public const REASON_ACCOUNT_MISMATCH = 'cycle_account_mismatch';

    public const REASON_DATES_UNREADABLE = 'cycle_dates_unreadable';

    public const REASON_NOT_CURRENT = 'cycle_not_current';

    public const REASON_DATES_INVALID = 'cycle_dates_invalid';

    /** @var list<string> */
    public const REASONS = [
        self::REASON_EVIDENCE_ABSENT,
        self::REASON_ACCOUNT_MISMATCH,
        self::REASON_DATES_UNREADABLE,
        self::REASON_NOT_CURRENT,
        self::REASON_DATES_INVALID,
    ];

    public const SOURCE_PROVIDER_CYCLE = 'provider_cycle';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_SUPPLIER_FALLBACK = 'supplier_fallback';

    private function __construct(
        public string $state,
        public ?string $month,
        public ?CarbonImmutable $startsOn,
        public ?CarbonImmutable $nextBoundaryOn,
        public ?string $reason,
        public ?string $source,
    ) {}

    public static function resolved(CarbonImmutable $startsOn, CarbonImmutable $nextBoundaryOn): self
    {
        return new self(
            self::RESOLVED,
            $startsOn->format('Y-m'),
            $startsOn,
            $nextBoundaryOn,
            null,
            self::SOURCE_PROVIDER_CYCLE,
        );
    }

    public static function supplierFallback(CarbonImmutable $startsOn): self
    {
        return new self(
            self::RESOLVED,
            $startsOn->format('Y-m'),
            $startsOn,
            null,
            null,
            self::SOURCE_SUPPLIER_FALLBACK,
        );
    }

    public static function unresolved(string $reason): self
    {
        return new self(self::UNRESOLVED, null, null, null, $reason, null);
    }

    public function isResolved(): bool
    {
        return $this->state === self::RESOLVED;
    }
}
