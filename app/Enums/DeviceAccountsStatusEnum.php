<?php

namespace App\Enums;

enum DeviceAccountsStatusEnum: string
{
    case PENDING = 'pending';
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';
    case TERMINATED = 'terminated';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING    => 'قيد الانتظار',
            self::ACTIVE     => 'نشط',
            self::SUSPENDED  => 'موقوف',
            self::TERMINATED => 'ملغى',
            self::EXPIRED    => 'منتهي الصلاحية',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
