<?php

namespace App\Http\Resources\Supplier;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SupplierBillAttachmentResource extends JsonResource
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
            'supplier_bill_id'    => $this->supplier_bill_id,
            'daily_settlement_id' => $this->daily_settlement_id,
            'file_path' => $this->file_path,
            'file_url'  => $this->file_path ? asset('storage/' . $this->file_path) : null,
            'uploaded_by'         => $this->uploaded_by,

            'bill'                => new SupplierBillResource($this->whenLoaded('bill')),
            'daily_settlement'    => $this->whenLoaded('dailySettlement'),
            'uploader'            => $this->whenLoaded('uploader'),

            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}
