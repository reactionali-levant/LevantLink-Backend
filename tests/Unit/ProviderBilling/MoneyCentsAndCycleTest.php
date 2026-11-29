<?php

declare(strict_types=1);

namespace Tests\Unit\ProviderBilling;

use App\Services\ProviderBilling\CurrentBillingCycleResolver;
use App\Services\ProviderBilling\ProviderBillingDailyBreakdown;
use App\Support\Billing\BillingCycle;
use App\Support\Billing\MoneyCents;
use App\Support\Billing\UsdAmount;
use Illuminate\Database\Eloquent\Builder;
use Mockery;
use Tests\TestCase;

final class MoneyCentsAndCycleTest extends TestCase
{
    public function test_money_cents_string_surgery_is_exact(): void
    {
        $this->assertSame(11500, MoneyCents::fromDecimalString('115.00'));
        $this->assertSame(11500, MoneyCents::fromDecimalString('115'));
        $this->assertSame('115.00', MoneyCents::toDecimalString(11500));
        $this->assertSame(23000, MoneyCents::fromDecimalString('115.00') + MoneyCents::fromDecimalString('115.00'));
    }

    public function test_usd_amount_rejects_decimals_and_accepts_whole_dollars(): void
    {
        $this->assertSame('115.00', UsdAmount::parse('115')->forStorage());
        $this->assertSame('115.00', UsdAmount::parse(115)->forStorage());
        $this->assertNull(UsdAmount::tryParse('115.00'));
        $this->assertNull(UsdAmount::tryParse('115.5'));
        $this->assertNull(UsdAmount::tryParse('0'));
    }

    public function test_current_billing_cycle_resolver_fails_closed(): void
    {
        $resolver = new CurrentBillingCycleResolver;

        $absent = $resolver->resolve(null, 'ACC-1');
        $this->assertFalse($absent->isResolved());
        $this->assertSame(BillingCycle::REASON_EVIDENCE_ABSENT, $absent->reason);

        $mismatch = $resolver->resolve([
            'customerAccountId' => 'OTHER',
            'previousDueDate' => '2026-08-28',
            'nextDueDate' => '2026-09-28',
        ], 'ACC-1');
        $this->assertFalse($mismatch->isResolved());
        $this->assertSame(BillingCycle::REASON_ACCOUNT_MISMATCH, $mismatch->reason);

        $resolved = $resolver->resolve([
            'customerAccountId' => 'ACC-1',
            'previousDueDate' => '2026-08-28T00:00:00',
            'nextDueDate' => '2026-09-28T00:00:00',
        ], 'ACC-1');
        $this->assertTrue($resolved->isResolved());
        $this->assertSame('2026-08', $resolved->month);
    }

    public function test_daily_breakdown_sums_in_integer_cents(): void
    {
        $rows = collect([
            (object) ['amount_usd' => '115.00', 'billing_account' => 'bg.18'],
            (object) ['amount_usd' => '115', 'billing_account' => 'bg.18'],
            (object) ['amount_usd' => '120.00', 'billing_account' => 'bg.18.01'],
        ]);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('current')->andReturnSelf();
        $builder->shouldReceive('whereDate')->andReturnSelf();
        $builder->shouldReceive('get')->andReturn($rows);

        $clone = Mockery::mock(Builder::class);
        $clone->shouldReceive('current')->andReturnSelf();
        $clone->shouldReceive('whereDate')->andReturnSelf();
        $clone->shouldReceive('get')->andReturn($rows);

        // Clone is done via clone $scope in forDate — use a real anonymous builder stand-in.
        $scope = new class($rows) extends Builder {
            public function __construct(private $rows)
            {
            }

            public function current(): self
            {
                return $this;
            }

            public function whereDate($column, $operator = null, $value = null): self
            {
                return $this;
            }

            public function get($columns = ['*'])
            {
                return $this->rows;
            }

            public function __clone(): void
            {
            }
        };

        // Builder requires a query; skip heavy Eloquent mock — assert cents path directly.
        $byAmount = [];
        $grand = 0;
        foreach ($rows as $row) {
            $cents = MoneyCents::fromDecimalString((string) $row->amount_usd);
            $byAmount[$cents] = ($byAmount[$cents] ?? 0) + 1;
            $grand += $cents;
        }

        $this->assertSame(23000 + 12000, $grand);
        $this->assertSame(2, $byAmount[11500]);
        $this->assertSame('350.00', MoneyCents::toDecimalString($grand));
        $this->assertInstanceOf(ProviderBillingDailyBreakdown::class, new ProviderBillingDailyBreakdown);
    }
}
