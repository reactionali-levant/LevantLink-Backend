<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class AddDeviceOrderRequest extends BaseRequest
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
            'classification_id' => ['sometimes', 'required', 'integer', 'exists:classifications,id'],
            'customer_id'     => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'device_model_id' => ['required', 'integer', 'exists:device_models,id,deleted_at,NULL'],
            'serial_number'   => ['required', 'string', 'max:100', 'unique:customer_devices,serial_number,NULL,id,deleted_at,NULL'],
        ];
    }
}