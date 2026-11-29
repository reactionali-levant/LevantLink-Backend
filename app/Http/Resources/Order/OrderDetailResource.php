<?php

namespace App\Http\Resources\Order;

use App\Enums\OrderStatusEnum;
use Illuminate\Http\Request;

class OrderDetailResource extends OrderResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'status' => $this->whenLoaded('status', fn () => [
                'name' => $this->status->name,
                'slug' => OrderStatusEnum::tryFrom((int) $this->status_id)?->nameEn(),
            ]),
        ]);
    }
}
