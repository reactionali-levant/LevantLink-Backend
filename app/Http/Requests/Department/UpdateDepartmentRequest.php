<?php

namespace App\Http\Requests\Department;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends BaseRequest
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
        $departmentParam = $this->route('department') ?? $this->route('id');
        $departmentId = is_object($departmentParam) ? $departmentParam->id : $departmentParam;

        return [
            'name'       => ['sometimes', 'array'],
            'name.ar'    => [
                'sometimes', 
                'required', 
                'string', 
                'max:255', 
                Rule::unique('departments', 'name->ar')->ignore($departmentId),
            ],
            'name.en'    => [
                'nullable', 
                'string', 
                'max:255', 
                Rule::unique('departments', 'name->en')->ignore($departmentId),
            ],
            'manager_id' => ['nullable', 'integer', 'exists:users,id,deleted_at,NULL'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.array'          => __('department.name_array'),

            'name.ar.required'    => __('department.name_ar_required'),
            'name.ar.string'      => __('department.name_ar_string'),
            'name.ar.max'         => __('department.name_ar_max'),
            'name.ar.unique'      => __('department.name_ar_unique'),

            'name.en.string'      => __('department.name_en_string'),
            'name.en.max'         => __('department.name_en_max'),
            'name.en.unique'      => __('department.name_en_unique'),

            'manager_id.integer'  => __('department.manager_id_integer'),
            'manager_id.exists'   => __('department.manager_id_exists'),
        ];
    }
}