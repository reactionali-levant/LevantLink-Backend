<?php

namespace App\Enums;

enum TicketStatusEnum: int
{
    case OPEN   = 1;
    case CLOSED = 2;

    public function label(): string
    {
        return match ($this) {
            self::OPEN   => 'مفتوح',
            self::CLOSED => 'مغلق',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::OPEN   => 'open',
            self::CLOSED => 'closed',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
