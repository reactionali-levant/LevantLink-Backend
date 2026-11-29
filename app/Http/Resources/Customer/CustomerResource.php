<?php

namespace App\Http\Resources\Customer;

use App\Enums\CustomerTypeEnum;
use App\Http\Resources\Classification\ClassificationResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\Region\AreaResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeEnum = $this->type instanceof CustomerTypeEnum
            ? $this->type
            : CustomerTypeEnum::tryFrom((string) $this->type);

        return [
            'id'                => $this->id,
            'full_name'         => $this->full_name,
            'email'             => $this->email,
            'mobile'            => $this->mobile,
            'address'           => $this->address,
            'type'              => [
                'slug' => $typeEnum?->value,
                'name' => $typeEnum?->label(),
            ],
            'balance'           => $this->when($this->classification_id === null, $this->balance ?? 0.00),
            'email_verified_at' => $this->email_verified_at?->toDateTimeString(),
            'area_id'           => $this->area_id,
            'classification_id' => $this->classification_id,
            'classification'    => new ClassificationResource($this->whenLoaded('classification')),
            'area'              => new AreaResource($this->whenLoaded('area')),
            'device_accounts'   => DeviceAccountResource::collection($this->whenLoaded('deviceAccounts')),
            'created_at'        => $this->created_at?->toDateTimeString(),
            'updated_at'        => $this->updated_at?->toDateTimeString(),
        ];
    }
}
