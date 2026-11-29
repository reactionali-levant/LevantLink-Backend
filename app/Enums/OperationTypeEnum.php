<?php

namespace App\Enums;

enum OperationTypeEnum: string
{
    case ACTIVATION = 'activation';
    case RENEWAL = 'renewal';
    case TRANSFER = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVATION => 'تفعيل',
            self::RENEWAL => 'تجديد',
            self::TRANSFER => 'نقل',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
