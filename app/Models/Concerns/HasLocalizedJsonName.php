<?php

namespace App\Models\Concerns;

trait HasLocalizedJsonName
{
    public function getNameAttribute(mixed $value): string
    {
        if (empty($value)) {
            return '';
        }

        $names = is_array($value) ? $value : json_decode($value, true);

        if (is_string($names)) {
            $names = json_decode($names, true);
        }

        if (is_array($names)) {
            $locale = app()->getLocale();

            return $names[$locale] ?? $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($value) ? $value : '';
    }
}
