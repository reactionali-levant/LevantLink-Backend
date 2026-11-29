<?php

namespace App\Http\Resources\Device;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\DeviceAccountsStatusEnum;
use App\Http\Resources\Customer\CustomerResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerDeviceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusEnum = $this->status instanceof CustomerDeviceStatusEnum
            ? $this->status
            : CustomerDeviceStatusEnum::tryFrom((string) ($this->status->name ?? $this->status));

        $deviceModel = $this->deviceModel;
        $deviceType  = $deviceModel?->deviceType;

        return [
            'id'              => $this->id,
            'customer_id'     => $this->customer_id,
            'device_id'       => $this->device_id,
            'device_model_id' => $this->device_model_id,
            'status'          => [
                'slug' => (string) ($statusEnum?->value ?? $this->status),
                'name' => $statusEnum?->label() ?? (string) $this->status,
            ],
            'serial_number'   => $this->serial_number,

            'device'          => $deviceModel?->name ?? '-',
            'device_name'     => $deviceModel?->name ?? '-',
            'type'            => $deviceType?->name ?? '-',
            'device_type'     => $deviceType?->name ?? '-',

            'customer'        => CustomerResource::make($this->whenLoaded('customer')),
            'device_details'  => DeviceResource::make($this->whenLoaded('device')),
            'device_model'    => DeviceModelResource::make($deviceModel),
            'account'         => $this->when($this->relationLoaded('account'), function () {
                if (! $this->account) {
                    return null;
                }

                $status = $this->account->status instanceof DeviceAccountsStatusEnum
                    ? $this->account->status
                    : DeviceAccountsStatusEnum::tryFrom((string) ($this->account->status->value ?? $this->account->status));

                return [
                    'id'     => $this->account->id,
                    'status' => [
                        'slug' => (string) ($status?->value ?? $this->account->status),
                        'name' => $status?->label() ?? (string) $this->account->status,
                    ],
                ];
            }),
            'created_at'      => $this->created_at?->toDateTimeString(),
            'updated_at'      => $this->updated_at?->toDateTimeString(),
        ];
    }
}
