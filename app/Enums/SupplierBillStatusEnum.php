<?php

namespace App\Enums;

enum SupplierBillStatusEnum: string
{
    case ACTIVE = 'active';
    case PENDING = 'pending';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'فعال',
            self::PENDING => 'قيد المعالجة',
            self::CANCELLED => 'ملغى',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
