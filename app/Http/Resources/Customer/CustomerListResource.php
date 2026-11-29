<?php

namespace App\Http\Resources\Customer;

use App\Http\Resources\Device\DeviceAccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerListResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'full_name'         => $this->full_name,
            'email'             => $this->email,
            'mobile'            => $this->mobile,
            'address'           => $this->address,
            'type'              => $this->type ? [
                'slug' => (string) ($this->type->value ?? $this->type->name ?? $this->type),
                'name' => method_exists($this->type, 'label') ? $this->type->label() : (string) $this->type,
            ] : null,
            'email_verified_at' => $this->email_verified_at?->toDateTimeString(),
            'device_accounts'   => DeviceAccountResource::collection($this->whenLoaded('deviceAccounts')),
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
