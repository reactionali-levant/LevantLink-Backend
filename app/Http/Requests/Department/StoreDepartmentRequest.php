<?php

namespace App\Http\Requests\Department;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends BaseRequest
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
            'name'       => ['required', 'array'],
            'name.ar'    => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('departments', 'name->ar'),
            ],
            'name.en'    => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('departments', 'name->en'),
            ],
            'manager_id' => ['nullable', 'integer', 'exists:users,id,deleted_at,NULL'],
        ];
    }

    /**
     * Custom validation messages using translatable keys.
     */
    public function messages(): array
    {
        return [
            'name.required'       => __('department.name_required'),
            'name.array'          => __('department.name_array'),

            'name.ar.required'    => __('department.name_ar_required'),
            'name.ar.string'      => __('department.name_ar_string'),
            'name.ar.max'         => __('department.name_ar_max'),
            'name.ar.unique'      => __('department.name_ar_unique'),

            'name.en.required'    => __('department.name_en_required'),
            'name.en.string'      => __('department.name_en_string'),
            'name.en.max'         => __('department.name_en_max'),
            'name.en.unique'      => __('department.name_en_unique'),

            'manager_id.integer'  => __('department.manager_id_integer'),
            'manager_id.exists'   => __('department.manager_id_exists'),
        ];
    }
}