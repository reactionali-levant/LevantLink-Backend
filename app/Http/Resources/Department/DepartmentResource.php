<?php

namespace App\Http\Resources\Department;

use App\Http\Resources\User\UserListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartmentResource extends JsonResource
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

        return [
            'id'      => $this->id,
            'name'       => [
                'ar' => $translations['ar'] ?? (is_string($this->name) ? $this->name : null),
                'en' => $translations['en'] ?? null,
            ],
            'manager' => UserListResource::make($this->whenLoaded('manager')),
            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}
