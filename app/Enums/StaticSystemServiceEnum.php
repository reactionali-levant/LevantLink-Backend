<?php

namespace App\Enums;

enum StaticSystemServiceEnum: int
{
    case ADD_OLD_DEVICE = 1;
    case TERMINATION    = 2;
    case SUSPEND        = 3;
    case REACTIVATION   = 4;
    case INSTALLATION    = 5;
    case ACTIVATE_DEVICE = 6;
    case DAYS_DIFFERENCE = 7;

    public function label(): string
    {
        return match ($this) {
            self::ADD_OLD_DEVICE => 'إضافة جهاز قديم',
            self::TERMINATION    => 'إلغاء جهاز',
            self::SUSPEND        => 'إيقاف مؤقت',
            self::REACTIVATION   => 'إعادة التفعيل',
            self::INSTALLATION   => 'تركيب جهاز',
            self::ACTIVATE_DEVICE => 'تفعيل جهاز',
            self::DAYS_DIFFERENCE => 'فرق الأيام',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::ADD_OLD_DEVICE => 'add_old_device',
            self::TERMINATION    => 'termination',
            self::SUSPEND        => 'suspend',
            self::REACTIVATION   => 'reactivation',
            self::INSTALLATION   => 'installation',
            self::ACTIVATE_DEVICE   => 'activate_device',
            self::DAYS_DIFFERENCE => 'days_difference',
        };
    }

    public function type(): ServiceTypeEnum
    {
        return ServiceTypeEnum::SYSTEM;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
