<?php

namespace App\Enums;

enum TransactionStatusEnum: string
{
    case PENDING   = 'pending';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING   => 'معلق',
            self::COMPLETED => 'مكتمل',
            self::CANCELLED => 'ملغى',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
