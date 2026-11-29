<?php

namespace App\Models\Concerns;

trait HasAvailableFilters
{
    abstract public static function getAvailableFilters(): array;

    public static function filterKeys(): array
    {
        return array_column(static::getAvailableFilters(), 'name');
    }
}
