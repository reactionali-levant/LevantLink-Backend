<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderUpdateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeData = null;
        if ($this->type) {
            $typeData = [
                'slug' => (string) ($this->type->value ?? $this->type),
                'name' => method_exists($this->type, 'label')
                    ? $this->type->label()
                    : (string) ($this->type->value ?? $this->type),
            ];
        }

        return [
            'id'              => $this->id,
            'old_service_id'  => $this->old_service_id,
            'new_service_id'  => $this->new_service_id,
            'days_difference' => $this->days_difference,
            'type'            => $typeData,
            'old_service'     => $this->whenLoaded('oldService', fn($service) => [
                'id'   => $service->id,
                'name' => $service->name,
            ]),
            'new_service'     => $this->whenLoaded('newService', fn($service) => [
                'id'   => $service->id,
                'name' => $service->name,
            ]),
        ];
    }
}
