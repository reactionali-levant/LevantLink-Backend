<?php

namespace App\Http\Resources\Order;

use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Device\CustomerDeviceResource;
use App\Http\Resources\Device\DeviceAccountResource;
use App\Http\Resources\Invoice\InvoiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                         => $this->id,
            'customer'         => $this->whenLoaded('customer', fn($customer) => [
                'id'        => $customer->id,
                'full_name' => $customer->full_name,
                'mobile'    => $customer->mobile,
                'type'      => $customer->type?->value,
            ]),
            'order_type'                 => $this->orderType->name,
            'warehouse_id'               => $this->warehouse_id,
            'warehouse'                  => $this->whenLoaded('warehouse', fn ($warehouse) => [
                'id'   => $warehouse->id,
                'name' => $warehouse->name,
            ]),
            'status'                     => $this->whenLoaded(
                'status',
                fn() =>
                is_array($this->status?->name) || is_object($this->status?->name)
                    ? ($this->status->name[app()->getLocale()] ?? $this->status->name['ar'] ?? $this->status->name)
                    : $this->status?->name
            ),
            'invoice'                    => InvoiceResource::make($this->whenLoaded('invoice')),
            'account'                    => DeviceAccountResource::make($this->whenLoaded('account')),
            'customer_device'            => CustomerDeviceResource::make($this->whenLoaded('customerDevice')),
            'customer_devices'           => CustomerDeviceResource::collection($this->whenLoaded('customerDevices')),
            'purchases'                  => OrderPurchaseResource::collection($this->whenLoaded('orderPurchases')),
            'updates'                    => OrderUpdateResource::collection($this->whenLoaded('orderUpdates')),
            'logs'                       => OrderLogResource::collection($this->whenLoaded('logs')),
            'cancel_note'                => $this->cancel_note,
            'created_at'                 => $this->created_at?->toDateTimeString(),
            'updated_at'                 => $this->updated_at?->toDateTimeString(),
        ];
    }
}
