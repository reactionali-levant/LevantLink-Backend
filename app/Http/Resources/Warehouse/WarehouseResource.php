<?php

namespace App\Http\Resources\Warehouse;

use App\Http\Resources\Region\AreaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $rawTranslations = $this->getRawOriginal('name');

        return [
            'id'           => $this->id,
            'name'               => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
            'translations' => is_string($rawTranslations) ? json_decode($rawTranslations, true) : $rawTranslations,
            'is_active'    => (bool) $this->is_active ? __('warehouse.common.active') : __('warehouse.common.inactive'),
            'area_id'      => $this->area_id,
            'area'         => AreaResource::make($this->whenLoaded('area')),
            'devices'      => $this->whenLoaded('devices', fn() => $this->devices->map(fn($device) => [
                'id'       => $device->id,
                'name'     => $device->name,
                'quantity' => (int) ($device->pivot?->quantity ?? 0),
            ])),

            'created_at'   => $this->created_at?->toDateTimeString(),
            'updated_at'   => $this->updated_at?->toDateTimeString(),
        ];
    }
}
