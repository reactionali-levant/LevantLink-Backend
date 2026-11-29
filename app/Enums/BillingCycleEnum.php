<?php

namespace App\Enums;

enum BillingCycleEnum: string
{
    case MONTHLY = 'monthly';
    case SEMI_MONTHLY = 'semi_monthly';

    public function label(): string
    {
        return match ($this) {
            self::MONTHLY => 'شهرية',
            self::SEMI_MONTHLY => 'نصف شهرية',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
