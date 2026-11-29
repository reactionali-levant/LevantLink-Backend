<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreDeviceModelRequest extends BaseRequest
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
            'name'           => ['required', 'array'],
            'name.ar'        => ['required', 'string', 'max:255'],
            'name.en'        => ['nullable', 'string', 'max:255'],
            'device_type_id' => ['required', 'integer', 'exists:device_types,id,deleted_at,NULL'],
            'price'          => ['required', 'numeric', 'min:0'],
        ];
    }
}