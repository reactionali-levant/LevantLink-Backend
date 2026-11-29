<?php

namespace App\Http\Resources\Classification;

use Illuminate\Http\Request;

class ClassificationDetailsResource extends ClassificationResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'name'     => $this->localizedName(),
            'translated_name' =>$this->translatedName,
            'children' => self::collection($this->whenLoaded('children')),
            'agency_structure' => $this->when($this->parent_id === null, $this->agency_structure),
            'agencies_count' => $this->whenCounted('agencies'),
            'order_agencies_count' => $this->whenHas('order_agencies_count'),
        ]);
    }

    /**
     * @return array{ar: string|null, en: string|null}
     */
    private function localizedName(): array
    {
        $raw = $this->name;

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
