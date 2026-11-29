<?php

namespace App\Enums;

enum CustomerDeviceStatusEnum: string
{
    case PENDING  = 'pending';
    case APPROVED = 'approved';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'معلق',
            self::APPROVED => 'مقبول',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
