<?php

namespace App\Http\Resources\Order;

use App\Http\Resources\Device\DeviceModelResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderPurchaseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'quantity'     => (int) $this->quantity,
            'device_model'    => $this->whenLoaded('deviceModel', fn($model) => [
                'id' => $model->id,
                'name' => $model->name,
            ]),
        ];
    }
}
