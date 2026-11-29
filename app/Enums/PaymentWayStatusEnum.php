<?php

namespace App\Enums;

enum PaymentWayStatusEnum: string
{
    case ACTIVE   = 'active';
    case INACTIVE = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE   => 'نشط',
            self::INACTIVE => 'غير نشط',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
