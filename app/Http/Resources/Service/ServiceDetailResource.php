<?php

namespace App\Http\Resources\Service;

use Illuminate\Http\Request;

class ServiceDetailResource extends ServiceResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'name' => $this->translatedName(),
            'translated_name' => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
        ]);
    }

    /**
     * @return array{ar: string|null, en: string|null}
     */
    private function translatedName(): array
    {
        $raw = $this->getRawOriginal('name');

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            $raw = [];
        }

        return [
            'ar' => $raw['ar'] ?? null,
            'en' => $raw['en'] ?? null,
        ];
    }
}
