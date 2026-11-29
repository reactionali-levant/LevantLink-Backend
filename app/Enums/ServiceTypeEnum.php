<?php

namespace App\Enums;

enum ServiceTypeEnum: string
{
    case SUBSCRIPTION = 'subscription';
    case SYSTEM       = 'system';

    public function label(): string
    {
        return match ($this) {
            self::SUBSCRIPTION => 'اشتراك',
            self::SYSTEM       => 'النظام',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
