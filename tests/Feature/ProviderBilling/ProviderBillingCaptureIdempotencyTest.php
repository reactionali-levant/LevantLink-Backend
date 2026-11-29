<?php

declare(strict_types=1);

namespace Tests\Feature\ProviderBilling;

use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Services\ProviderBilling\ProviderBillingCapture;
use App\Services\ProviderBilling\ProviderBillingCaptureService;
use App\Support\Billing\ProviderBillingPeriod;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Minimal capture contract tests (no full DB fixture — greenfield port).
 *
 * Full HTTP idempotency coverage lands when pairing + capturer fixtures are
 * shared with the finance workspace. Until then these pin the replay contract
 * the controller relies on.
 */
final class ProviderBillingCaptureIdempotencyTest extends TestCase
{
    public function test_capture_result_flags_replay_separately_from_fresh_write(): void
    {
        $entry = new ProviderBillingEntry;
        $entry->public_id = '01TESTPUBLICID000000000000';

        $fresh = new ProviderBillingCapture($entry, replayed: false);
        $replay = new ProviderBillingCapture($entry, replayed: true);

        $this->assertFalse($fresh->replayed);
        $this->assertTrue($replay->replayed);
        $this->assertSame($entry, $fresh->entry);
    }

    public function test_duplicate_error_constant_is_stable_for_http_409_mapping(): void
    {
        $this->assertSame('provider_billing_duplicate_exists', ProviderBillingCaptureService::ERR_DUPLICATE);
    }

    public function test_billing_period_derives_month_from_business_clock(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-09-09 12:00:00', 'UTC'));

        $period = ProviderBillingPeriod::forCapture('2026-09-06');

        $this->assertSame('2026-09-06', $period->dueDate->toDateString());
        $this->assertSame($period->paidOn->format('Y-m'), $period->month);

        CarbonImmutable::setTestNow();
    }
}
