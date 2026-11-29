<?php

namespace App\Enums;

enum SystemServiceEnum: int
{
    case ADD_OLD_DEVICE  = 1;
    public function label(): string
    {
        return match ($this) {
            self::ADD_OLD_DEVICE   => 'إضافة جهاز قديم',
        };
    }
}
