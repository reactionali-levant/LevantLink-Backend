<?php

namespace App\Enums;

enum CustomerTypeEnum: string
{
    case GOVERNMENT_AGENCY = 'government_agency';
    case PERSON = 'person';
    case COMPANY = 'company';

    public function label(): string
    {
        return match ($this) {
            self::GOVERNMENT_AGENCY => "جهة حكومية",
            self::PERSON => "فرد",
            self::COMPANY => "شركة",
        };
    }
    public function filterLabel(): string
    {
        return match ($this) {
            self::PERSON => "فرد",
            self::COMPANY => "شركة",
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
