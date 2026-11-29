<?php

namespace App\Http\Resources\Order;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderLogResource extends JsonResource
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
            'old_status'    => $this->whenLoaded('oldStatus', fn ($status) => $status->name),
            'new_status'    => $this->whenLoaded('newStatus', fn ($status) => $status->name),
            'created_by'    => $this->whenLoaded('createdBy', fn ($user) => [
                'id'   => $user->id,
                'name' => $user->name,
            ]),
            'created_at'    => $this->created_at?->toDateTimeString(),
        ];
    }
}
