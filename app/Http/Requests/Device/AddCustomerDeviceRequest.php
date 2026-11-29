<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class AddCustomerDeviceRequest extends BaseRequest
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
            'order_id'  => [
                'required', 
                'integer', 
                'exists:orders,id,deleted_at,NULL',
            ],
            'device_id' => [
                'required', 
                'integer', 
                'exists:devices,id',
                'unique:customer_devices,device_id,NULL,id,deleted_at,NULL',
            ],
        ];
    }
}
