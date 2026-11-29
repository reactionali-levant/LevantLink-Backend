<?php

namespace App\Http\Resources\Device;

use App\Http\Resources\User\UserResource;
use App\Http\Resources\Warehouse\WarehouseResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'serial_number' => $this->serial_number,
            'price'         => (float) $this->price,
            'status'        => $this->status ? [
                'slug' => (string) ($this->status->value ?? $this->status->name ?? $this->status),
                'name' => method_exists($this->status, 'label') ? $this->status->label() : (string) $this->status,
            ] : null,
            'device_model'  => [
                'id'   => $this->deviceModel?->id,
                'name' => $this->deviceModel?->name ?? '-',
            ],
            'warehouse'     => [
                'id'           => $this->warehouse?->id,
                'name'         => $this->warehouse?->name ?? '-',
                'translations' => $this->warehouse?->translations ?? null,
            ],

            'created_by'       => UserResource::make($this->whenLoaded('createdBy')),
            'accounts'         => DeviceAccountResource::collection($this->whenLoaded('deviceAccounts')),
            'customer_devices' => CustomerDeviceResource::collection($this->whenLoaded('customerDevices')),
            'created_at'       => $this->created_at?->toDateTimeString(),
            'updated_at'       => $this->updated_at?->toDateTimeString(),
        ];
    }
}
