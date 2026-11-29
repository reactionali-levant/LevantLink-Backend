<?php

namespace App\Http\Requests\Warehouse;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWarehouseRequest extends BaseRequest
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
            'name'      => ['sometimes', 'array'],
            'name.ar'   => ['required_with:name', 'string', 'max:255'],
            'name.en'   => ['nullable', 'string', 'max:255'],
            'area_id'   => ['sometimes', 'integer', 'exists:areas,id,deleted_at,NULL'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
