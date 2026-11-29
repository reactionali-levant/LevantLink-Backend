<?php

namespace App\Http\Resources\Subscribe;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
       $service = $this->services->first();

        return [
            'customer' => [
                'id'        => $this->id,
                'full_name' => $this->full_name,
                'balance'   => (float) $this->balance,
            ],
            'service' => $service ? [
                'id'    => $service->id,
                'name'  => $service->name, 
                'price' => (float) $service->price,
            ] : null,
            'subscription_info' => $service ? [
                'status'     => $service->pivot->status ?? 'active',
                'created_at' => $service->pivot->created_at?->toDateTimeString(),
                'updated_at' => $service->pivot->updated_at?->toDateTimeString(),
            ] : null,
        ];
    }
}
