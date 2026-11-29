<?php

namespace App\Enums;

enum PaymentWayTypeEnum: int
{
    case CASH = 1;
    case SHAM_CASH = 2;

    public function label(): string
    {
        return match ($this) {
            self::CASH       => 'نقدي',
            self::SHAM_CASH     => 'شام كاش',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::CASH       => 'Cash',
            self::SHAM_CASH     => 'Sham Cash',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
