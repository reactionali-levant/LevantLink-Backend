<?php

namespace App\Enums;

enum TransactionTypeEnum: string
{
    case DEBIT  = 'debit';
    case CREDIT = 'credit';
    case WITHDRAW = 'withdraw';

    public function label(): string
    {
        return match ($this) {
            self::DEBIT  => 'مدين',
            self::CREDIT => 'ائتمان',
            self::WITHDRAW => 'سحب'
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
