<?php

namespace App\Http\Resources\Device;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceModelResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'name'           => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
            'device_type_id' => $this->device_type_id,
            'device_type'    => DeviceTypeResource::make($this->whenLoaded('deviceType')),
            'price'          => (float) $this->price,
            'created_at'     => $this->created_at?->toDateTimeString(),
        ];
    }
}