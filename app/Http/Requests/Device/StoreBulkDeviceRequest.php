<?php

namespace App\Http\Requests\Device;

use App\Enums\DeviceStatusEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rules\Enum;

class StoreBulkDeviceRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'devices' => [
                'required',
                'array',
                'min:1',
            ],

            'devices.*.serial_number' => [
                'required',
                'string',
                'max:100',
                'distinct',
                'unique:devices,serial_number',
            ],

            'devices.*.device_model_id' => [
                'required',
                'integer',
                'exists:device_models,id,deleted_at,NULL',
            ],

            'devices.*.warehouse_id' => [
                'required',
                'integer',
                'exists:warehouses,id,deleted_at,NULL',
            ],

            'devices.*.price' => [
                'required',
                'numeric',
                'min:0',
            ],

            'devices.*.status' => [
                'nullable',
                new Enum(DeviceStatusEnum::class),
            ],
        ];
    }
}