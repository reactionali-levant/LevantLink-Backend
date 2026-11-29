<?php

namespace App\Enums;

enum DeviceStatusEnum: string
{
    case AVAILABLE = 'available';
    case SOLD      = 'sold';
    case DISPOSED  = 'disposed';
    case APPROVED  = 'approved';
    case REJECTED  = 'rejected';
    case RESERVED   = 'reserved';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'متوفر',
            self::SOLD      => 'تم البيع',
            self::DISPOSED  => 'مُتلف',
            self::APPROVED  => 'مقبول',
            self::REJECTED  => 'مرفوض',
            self::RESERVED   => 'محجوز',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
