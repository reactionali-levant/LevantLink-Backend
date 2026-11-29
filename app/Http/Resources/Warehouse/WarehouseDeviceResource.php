<?php

namespace App\Http\Resources\Warehouse;

use App\Http\Resources\Device\DeviceModelResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseDeviceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusData = null;
        if ($this->status) {
            $statusData = [
                'slug' => (string) ($this->status->value ?? $this->status->name ?? $this->status),
                'name' => method_exists($this->status, 'label') 
                    ? $this->status->label() 
                    : (string) ($this->status->name ?? $this->status->value ?? $this->status),
            ];
        }

        return [
            'id'            => $this->id,
            'serial_number' => $this->serial_number,
            'status'        => $statusData,
            'price'         => (float) $this->price,
            'device_model'  => $this->whenLoaded('deviceModel', function () {
                $raw = $this->deviceModel->getRawOriginal('name');
                $names = is_array($raw)
                    ? $raw
                    : (is_string($raw) && $raw !== '' ? json_decode($raw, true) : []);

                if (! is_array($names)) {
                    $names = [];
                }

                return [
                    'id'   => $this->deviceModel->id,
                    'name' => $names['ar'] ?? $names['en'] ?? null,
                ];
            }),
            'created_at'    => $this->created_at?->toDateTimeString(),
            'updated_at'    => $this->updated_at?->toDateTimeString(),
        ];
    }
}