<?php

namespace App\Enums;

enum UserStatusEnum: string
{
    case ACTIVE = 'active';
    case DISABLED = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => "نشط",
            self::DISABLED => "غير نشط",
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::ACTIVE => 'active',
            self::DISABLED => 'disabled',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
