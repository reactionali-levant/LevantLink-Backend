<?php

declare(strict_types=1);

namespace App\Services\ProviderBilling;

use App\Models\ProviderBilling\ProviderBillingEntry;

/**
 * What a capture attempt produced.
 *
 * `replayed` is the difference between 201 and 200 on the wire, and it exists so
 * the supplier's panel can say "already recorded" rather than "recorded" without
 * the controller having to re-query anything.
 */
final readonly class ProviderBillingCapture
{
    public function __construct(
        public ProviderBillingEntry $entry,
        public bool $replayed,
    ) {}
}
