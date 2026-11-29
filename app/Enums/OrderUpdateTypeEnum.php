<?php

namespace App\Enums;

enum OrderUpdateTypeEnum: string
{
    case DIRECT = 'direct';
    case SCHEDULED = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::DIRECT   => 'مباشر',
            self::SCHEDULED => 'غير مباشر',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
