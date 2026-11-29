<?php

namespace App\Http\Resources\Supplier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierBillResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                  => $this->id,
            'supplier_id'         => $this->supplier_id,
            'supplier'            => $this->whenLoaded('supplier'), 
            'starlink_acc_number' => $this->starlink_acc_number,
            'billing_account'     => $this->billing_account,
            'real_total'          => $this->real_total,
            'starlink_currency'   => $this->starlink_currency,
            'billing_cycle'       => $this->billing_cycle,
            'operation_type'      => $this->operation_type,
            'status'              => $this->status,
            'notes'               => $this->notes,
            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}
