<?php

namespace App\Http\Resources\Region;

use App\Http\Resources\Customer\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AreaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $translations = method_exists($this->resource, 'getTranslations')
            ? $this->getTranslations('name')
            : [];

        if (empty($translations)) {
            $raw = $this->getRawOriginal('name') ?? $this->name;
            if (is_string($raw) && str_starts_with(trim($raw), '{')) {
                $translations = json_decode($raw, true) ?? [];
            } elseif (is_array($raw)) {
                $translations = $raw;
            }
        }

        $locale = app()->getLocale();
        $name = is_array($translations)
            ? ($translations[$locale] ?? $translations['ar'] ?? $translations['en'] ?? $this->name)
            : $this->name;

        return [
            "id"        => $this->id,
            'name'      => is_array($name) ? ($name['ar'] ?? '') : $name, 
            "code"      => $this->code,
            "city_id"   => $this->city_id,
            "city"      => CityResource::make($this->whenLoaded('city')),
            "customers" => CustomerResource::collection($this->whenLoaded('customers')),
        ];
    }
}
