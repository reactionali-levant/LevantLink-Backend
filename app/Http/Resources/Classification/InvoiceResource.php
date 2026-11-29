<?php

namespace App\Http\Resources\Classification;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Http\Resources\Billing\TransactionResource;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\Invoice\InvoiceItemResource;
use App\Http\Resources\User\UserListResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $typeEnum = $this->type instanceof InvoiceTypeEnum
            ? $this->type
            : InvoiceTypeEnum::tryFrom((string) ($this->type->name ?? $this->type));

        $statusEnum = $this->status instanceof InvoiceStatusEnum
            ? $this->status
            : InvoiceStatusEnum::tryFrom((string) ($this->status->name ?? $this->status));

        return [
            'id'                => $this->id,
            'agency'            => $this->whenLoaded('customer', fn ($agency) => [
                'name' => $agency->full_name,
                'branch_name' => $agency->classification?->parent_id ? $agency->classification->name : null,
            ]),
            'total'             => (float) $this->total,
            'type'        => [
                'slug' => $typeEnum?->value ?? $typeEnum?->name ?? ($this->type->name ?? $this->type),
                'name' => method_exists($typeEnum, 'label')
                    ? $typeEnum?->label()
                    : InvoiceTypeEnum::getLabelByName($this->type->name ?? $this->type),
            ],
            'status'      => [
                'slug' => $statusEnum?->value ?? $statusEnum?->name ?? ($this->status->name ?? $this->status),
                'name' => method_exists($statusEnum, 'label')
                    ? $statusEnum?->label()
                    : InvoiceStatusEnum::getLabelByName($this->status->name ?? $this->status),
            ],
            'paid_by'           => UserListResource::make($this->whenLoaded('paidBy')),
            'note' => $this->note,
            'created_at'        => $this->created_at?->toIso8601String(),
            'due_at'            => $this->due_at?->toDateString(),
            'paid_at'           => $this->paid_at?->toIso8601String(),
        ];
    }
}
