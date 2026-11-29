<?php

declare(strict_types=1);

namespace Tests\Unit\ProviderBilling;

use App\Services\ProviderBilling\ProviderBillingCapture;
use App\Services\ProviderBilling\ProviderBillingCaptureService;
use App\Support\Billing\ProviderBillingPeriod;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/**
 * Contract-level checks for capture rules that do not need a database.
 */
final class CaptureIdempotencyContractTest extends TestCase
{
    public function test_capture_error_constants_match_contract(): void
    {
        $this->assertSame('provider_billing_duplicate_exists', ProviderBillingCaptureService::ERR_DUPLICATE);
        $this->assertSame('invalid_provider_account_number', ProviderBillingCaptureService::ERR_INVALID_ACC);
        $this->assertSame('invalid_operation_type', ProviderBillingCaptureService::ERR_OPERATION_TYPE);
    }

    public function test_billing_month_is_derived_from_business_paid_on_not_client_month(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-01 10:00:00', 'UTC'));

        $period = ProviderBillingPeriod::forCapture('2026-09-15');

        $this->assertSame('2026-09-15', $period->dueDate->toDateString());
        // paid_on / month come from business calendar "now", not the due date.
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}$/', $period->month);
        $this->assertSame($period->paidOn->format('Y-m'), $period->month);

        CarbonImmutable::setTestNow();
    }

    public function test_capture_result_distinguishes_replay(): void
    {
        $entry = new \App\Models\ProviderBilling\ProviderBillingEntry;
        $fresh = new ProviderBillingCapture($entry, replayed: false);
        $replay = new ProviderBillingCapture($entry, replayed: true);

        $this->assertFalse($fresh->replayed);
        $this->assertTrue($replay->replayed);
    }
}
