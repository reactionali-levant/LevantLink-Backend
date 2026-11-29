<?php

namespace App\Http\Resources\Service;

use App\Enums\ServiceTypeEnum;
use App\Http\Resources\Customer\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeEnum = $this->type instanceof ServiceTypeEnum
            ? $this->type
            : ServiceTypeEnum::tryFrom((string) ($this->type->value ?? $this->type));

        return [
            'id'                 => $this->id,
            'name'               => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
            'type'               => $this->type?->label(),
            'type_key'           => $typeEnum?->value,
            'price'              => (float) $this->price,
            //            'registration_price' => (float) $this->registration_price,
            //            'upgrade_fee'        => $this->when(
            //                $this->type === ServiceTypeEnum::SUBSCRIPTION,
            //                (float) $this->upgrade_fee
            //            ),
            //            'downgrade_fee'      => $this->when(
            //                $this->type === ServiceTypeEnum::SUBSCRIPTION,
            //                (float) $this->downgrade_fee
            //            ),
            'change_fee'         => $this->when(
                $this->type === ServiceTypeEnum::SUBSCRIPTION,
                (float) $this->change_fee
            ),
            'customers_count'    => $this->whenCounted('accounts'),
            'created_at'         => $this->created_at?->toDateTimeString(),
            'updated_at'         => $this->updated_at?->toDateTimeString(),
        ];
    }
}
