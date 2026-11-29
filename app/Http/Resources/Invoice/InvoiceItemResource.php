<?php

namespace App\Http\Resources\Invoice;

use App\Http\Resources\Device\DeviceModelResource;
use App\Http\Resources\Service\ServiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $unitPrice = (float) ($this->price ?? $this->service?->price ?? $this->deviceModel?->price ?? 0);
        $quantity  = (int) $this->quantity;

        return [
            'id'              => $this->id,
            'invoice_id'      => $this->invoice_id,
            'quantity'        => $quantity,
            'name'            => $this->service?->name ?? $this->deviceModel?->name,
            'device_model_id' => $this->device_model_id,
            'service_id'      => $this->service_id,
            'note'            => $this->note,
            'price'           => $unitPrice,
            'total'           => (float) ($this->total ?? ($unitPrice * $quantity)),
            'device_model'    => DeviceModelResource::make($this->whenLoaded('deviceModel')),
            'service'         => ServiceResource::make($this->whenLoaded('service')),
            'created_at'      => $this->created_at?->toDateTimeString(),
        ];
    }
}
