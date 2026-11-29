<?php

namespace App\Http\Requests\Device;

use App\Enums\DeviceStatusEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateDeviceRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $deviceId = $this->route('id') ?? $this->route('device');

        return [
            'device_model_id' => ['sometimes', 'integer', 'exists:device_models,id,deleted_at,NULL'],
            'warehouse_id'    => ['sometimes', 'integer', 'exists:warehouses,id,deleted_at,NULL'],
            'serial_number'   => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('devices', 'serial_number')->ignore($deviceId)
            ],
            'price'           => ['nullable', 'numeric', 'min:0'],
            'status'          => ['sometimes', new Enum(DeviceStatusEnum::class)],
        ];
    }
}
