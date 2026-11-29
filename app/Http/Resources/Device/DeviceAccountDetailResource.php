<?php

namespace App\Http\Resources\Device;

use App\Enums\DeviceAccountsStatusEnum;
use Illuminate\Http\Request;

class DeviceAccountDetailResource extends DeviceAccountResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $status = $this->status instanceof DeviceAccountsStatusEnum
            ? $this->status
            : DeviceAccountsStatusEnum::tryFrom((string) $this->status);

        return array_merge(parent::toArray($request), [
            'acc_number' => $this->acc_number,
            'can_edit_acc_number' => $request->user()?->can('device-account-assign') ?? false,
            'alameen_code' => $this->alameen_code,
            'can_edit_alameen_code' => $request->user()?->can('device-account-assign') ?? false,
            'status' => [
                'slug' => $status?->value,
                'name' => $status?->label(),
            ],
        ]);
    }
}
