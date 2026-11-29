<?php

declare(strict_types=1);

namespace App\Services\DueDates;

/**
 * @phpstan-type InvalidSample list<array{id:int,account_number:string,payment_date:string}>
 */
final readonly class CurrentMonthDueDateRefresh
{
    /**
     * @param  InvalidSample  $invalidSample
     */
    public function __construct(
        public string $month,
        public bool $dryRun,
        public int $examined,
        public int $valid,
        public int $changed,
        public int $current,
        public int $missing,
        public int $invalid,
        public array $invalidSample,
    ) {}
}
