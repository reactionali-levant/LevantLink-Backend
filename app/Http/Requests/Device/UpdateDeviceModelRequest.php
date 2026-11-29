<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeviceModelRequest extends BaseRequest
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
            'name'           => ['sometimes', 'array'],
            'name.ar'        => ['required_with:name', 'string', 'max:255'],
            'name.en'        => ['nullable', 'string', 'max:255'],
            'device_type_id' => ['sometimes', 'integer', 'exists:device_types,id,deleted_at,NULL'],
            'price'          => ['sometimes', 'numeric', 'min:0'],
        ];
    }
}
