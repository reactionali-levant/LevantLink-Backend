<?php

namespace App\Enums;

enum StaticOrderTypeEnum: int
{
    case ADD_DEVICE = 1;
    case PURCHASE   = 2;
    case ACTIVATION = 3;
    case TERMINATION = 4;
    case SUSPEND = 5;
    case INSTALLATION   = 6;
    case CHANGE_SUBSCRIPTION = 7;
    case REACTIVATION = 8;

    public function label(): string
    {
        return match ($this) {
            self::ADD_DEVICE       => 'إضافة جهاز',
            self::PURCHASE     => 'طلب شراء',
            self::ACTIVATION => 'طلب تفعيل',
            self::TERMINATION    => 'طلب إنهاء',
            self::SUSPEND     => 'طلب إيقاف مؤقت',
            self::INSTALLATION   => 'تركيب جهاز',
            self::CHANGE_SUBSCRIPTION => 'تغيير الاشتراك',
            self::REACTIVATION => 'طلب اعادة تفعيل',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::ADD_DEVICE       => 'add device',
            self::PURCHASE     => 'purchase',
            self::ACTIVATION => 'activation',
            self::TERMINATION    => 'termination',
            self::SUSPEND     => 'suspend',
            self::INSTALLATION   => 'installation',
            self::CHANGE_SUBSCRIPTION => 'change subscription',
            self::REACTIVATION => 'reactivation',
        };
    }
}
