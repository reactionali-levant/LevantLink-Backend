<?php

namespace App\Http\Requests\Device;

use App\Enums\DeviceStatusEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreDeviceRequest extends BaseRequest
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
            'device_model_id' => ['required', 'integer', 'exists:device_models,id,deleted_at,NULL'],
            'warehouse_id'    => ['required', 'integer', 'exists:warehouses,id,deleted_at,NULL'],
            'serial_number'   => ['required', 'string', 'max:100', 'unique:devices,serial_number'],
            'price'           => ['required', 'numeric', 'min:0'],
        ];
    }
}
