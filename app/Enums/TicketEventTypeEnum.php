<?php

namespace App\Enums;

enum TicketEventTypeEnum: int
{
    case OPEN    = 1;
    case CLOSE   = 2;
    case REOPEN  = 3;
    case FORWARD = 4;
    case ASSIGN  = 5;
    case COMMENT = 6;

    public function label(): string
    {
        return match ($this) {
            self::OPEN    => 'فتح',
            self::CLOSE   => 'إغلاق',
            self::REOPEN  => 'إعادة فتح',
            self::FORWARD => 'تحويل',
            self::ASSIGN  => 'تعيين',
            self::COMMENT => 'تعليق',
        };
    }

    public function nameEn(): string
    {
        return match ($this) {
            self::OPEN    => 'open',
            self::CLOSE   => 'close',
            self::REOPEN  => 'reopen',
            self::FORWARD => 'forward',
            self::ASSIGN  => 'assign',
            self::COMMENT => 'comment',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
