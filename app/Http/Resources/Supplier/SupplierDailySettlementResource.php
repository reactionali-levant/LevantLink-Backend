<?php

namespace App\Http\Resources\Supplier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierDailySettlementResource extends JsonResource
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
            'supplier_id'       => $this->supplier_id,
            'supplier'          => $this->whenLoaded('supplier'),
            'settlement_date'   => $this->settlement_date?->toDateString(),
            'total_real_amount' => $this->total_real_amount,
            'records_count'     => $this->records_count,
            'is_settled'        => $this->is_settled,
            'settled_by'        => $this->whenLoaded('settledBy'),
            'settled_at'        => $this->settled_at?->toIso8601String(),
            'notes'             => $this->notes,
            'created_at'        => $this->created_at?->toIso8601String(),
            'updated_at'        => $this->updated_at?->toIso8601String(),
        ];
    }
}
