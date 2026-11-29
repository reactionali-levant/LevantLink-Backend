<?php

namespace App\Enums;

enum CustomerRegistrationDeviceEnum: string
{
    case WITHOUT_DEVICE = 'without_device';
    case HAS_DEVICE = 'has_device';
    case PURCHASE_DEVICE = 'purchase_device';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
