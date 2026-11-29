<?php

namespace App\Http\Resources\Device;

use App\Enums\DeviceAccountsStatusEnum;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Service\ServiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DeviceAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusEnum = $this->status instanceof DeviceAccountsStatusEnum
            ? $this->status
            : DeviceAccountsStatusEnum::tryFrom((string) ($this->status->value ?? $this->status));

        $customerModel = $this->customerDevice?->customer ?? $this->customer;
        $customerFullName = $customerModel?->full_name ?? '-';

        $customerDevice = $this->customerDevice;

        $deviceModel = $customerDevice?->deviceModel 
            ?? $customerDevice?->device?->deviceModel;

        $deviceName = $deviceModel?->name ?? '-';
        $deviceTypeModel = $deviceModel?->deviceType;
        $deviceType = $deviceTypeModel?->name ?? '-';

        return [
            'id'            => $this->id,
            'serial_number' => $customerDevice?->serial_number ?? $this->serial_number ?? '-',
            'status'        => [
                'slug' => (string) ($statusEnum?->value ?? $this->status),
                'name' => $statusEnum?->label() ?? (string) $this->status,
            ],
            'expiry'        => $this->expiry?->toDateTimeString(),
            'join_date'     => $this->join_date?->toDateString(),
            'billing_account' => $this->billing_account,

            'device_name'   => $deviceName,
            'device_type'   => $deviceType,

            'customer'      => $customerModel ? [
                'id'        => $customerModel->id,
                'name'      => $customerFullName,
                'full_name' => $customerFullName,
                'email'     => $customerModel->email,
                'mobile'    => $customerModel->mobile,
                'type'      => $customerModel->type?->value,
            ] : null,

            'customer_device' => CustomerDeviceResource::make($this->whenLoaded('customerDevice')),
            'subscriptions'   => ServiceResource::collection($this->whenLoaded('subscriptions')),
            'created_at'      => $this->created_at?->toDateTimeString(),
            'updated_at'      => $this->updated_at?->toDateTimeString(),
        ];
    }
}
