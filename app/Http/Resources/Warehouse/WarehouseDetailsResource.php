<?php

namespace App\Http\Resources\Warehouse;

use App\Http\Resources\Region\AreaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseDetailsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $translations = $this->decodeName($this->getRawOriginal('name'));

        return [
            'id'                => $this->id,
            'name'              => $translations[app()->getLocale()] ?? $translations['ar'] ?? $translations['en'] ?? null,
            'translations'      => $translations ?: null,
            'is_active'         => (bool) $this->is_active,
            'status'            => $this->is_active ? __('warehouse.common.active') : __('warehouse.common.inactive'),
            'area'              => $this->whenLoaded('area', function () {
                $areaNames = $this->decodeName($this->area->getRawOriginal('name'));

                return [
                    'id'   => $this->area->id,
                    'name' => $areaNames[app()->getLocale()] ?? $areaNames['ar'] ?? $areaNames['en'] ?? null,
                ];
            }),

            'devices_count'     => (int) ($this->devices_count ?? 0),
            'devices_sold'      => (int) ($this->devices_sold ?? 0),
            'devices_available' => (int) ($this->devices_available ?? 0),
            'devices_reserved'  => (int) ($this->devices_reserved ?? 0),

            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeName(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
