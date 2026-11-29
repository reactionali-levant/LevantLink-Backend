<?php

namespace App\Enums;

enum InvoiceDiscountTypeEnum :string
{
    case PERCENTAGE   = 'percentage';
    case FIXED_AMOUNT = 'fixed_amount';

    public function label(): string
    {
        return match($this) {
            self::PERCENTAGE   => 'نسبة مئوية',
            self::FIXED_AMOUNT => 'قيمة ثابتة',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
