<?php

namespace App\Enums;

enum CustomerDeviceTypeEnum: string
{
    case COMPANY_SALE = 'company_sale';
    case EXTERNAL     = 'external';

    public function label(): string
    {
        return match ($this) {
            self::COMPANY_SALE => 'بيع الشركة',
            self::EXTERNAL     => 'خارجي',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
