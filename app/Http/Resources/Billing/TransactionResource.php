<?php

namespace App\Http\Resources\Billing;

use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Http\Resources\Classification\ClassificationResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Invoice\InvoiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeEnum = $this->type instanceof TransactionTypeEnum
            ? $this->type
            : TransactionTypeEnum::tryFrom((string) $this->type);

        $statusEnum = $this->status instanceof TransactionStatusEnum
            ? $this->status
            : TransactionStatusEnum::tryFrom((string) $this->status);

        return [
            'id'                => $this->id,
            'amount'            => (float) $this->amount,
            'note'              => $this->note,
            'type'             => [
                'slug' => $typeEnum?->value ?? $typeEnum?->name,
                'name' => $typeEnum?->label(),
            ],
            'status'             => [
                'slug' => $statusEnum?->value ?? $statusEnum?->name,
                'name' => $statusEnum?->label(),
            ],
            'cancel_note'       => $this->cancel_note,
            'customer'          => new CustomerResource($this->whenLoaded('customer')),
            'payment_way'       => new PaymentWayResource($this->whenLoaded('paymentWay')),
            'invoice'           => InvoiceResource::make($this->whenLoaded('invoice')),
            'classification'    => ClassificationResource::make($this->whenLoaded('classification')),
            'created_at'        => $this->created_at?->toDateTimeString()
        ];
    }
}
