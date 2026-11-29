<?php

namespace App\Http\Resources\Billing;

use App\Enums\PaymentWayStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentWayResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusEnum = $this->status instanceof PaymentWayStatusEnum
            ? $this->status
            : PaymentWayStatusEnum::tryFrom((string) $this->status);

        return [
            'id'                 => $this->id,
            'name'               => is_array($this->name) || is_object($this->name)
                ? ($this->name[app()->getLocale()] ?? $this->name['ar'] ?? $this->name)
                : $this->name,
            'status'             => [
                'slug' => $statusEnum?->value ?? $statusEnum?->name,
                'name' => $statusEnum?->label(),
            ],
            'transactions_count' => $this->whenCounted('transactions'),
            'transactions'       => TransactionResource::collection($this->whenLoaded('transactions')),
            'created_at'         => $this->created_at?->toDateTimeString(),
            'updated_at'         => $this->updated_at?->toDateTimeString(),
        ];
    }
}
