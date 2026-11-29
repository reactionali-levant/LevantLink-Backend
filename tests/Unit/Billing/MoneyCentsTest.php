<?php

declare(strict_types=1);

namespace Tests\Unit\Billing;

use App\Support\Billing\MoneyCents;
use PHPUnit\Framework\TestCase;

final class MoneyCentsTest extends TestCase
{
    public function test_from_decimal_string_handles_driver_spellings(): void
    {
        $this->assertSame(5500, MoneyCents::fromDecimalString('55'));
        $this->assertSame(5500, MoneyCents::fromDecimalString('55.00'));
        $this->assertSame(5500, MoneyCents::fromDecimalString('55.0'));
        $this->assertSame(11500, MoneyCents::fromDecimalString('115.00'));
    }

    public function test_to_decimal_string_is_two_places(): void
    {
        $this->assertSame('55.00', MoneyCents::toDecimalString(5500));
        $this->assertSame('0.00', MoneyCents::toDecimalString(0));
        $this->assertSame('115.00', MoneyCents::toDecimalString(11500));
    }
}
