<?php

namespace App\Http\Requests\Classification;

use App\Http\Requests\BaseRequest;
use App\Models\Classification\Classification;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateClassificationRequest extends BaseRequest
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
        $classificationParam = $this->route('classification') ?? $this->route('id');
        $classificationId = is_object($classificationParam) ? $classificationParam->id : $classificationParam;

        return [
            'agency_structure' => ['sometimes', 'required', Rule::in([
                Classification::AGENCIES_DIRECT, Classification::AGENCIES_NESTED,
            ])],
            'name'      => ['sometimes', 'array'],
            'name.ar'   => ['required_with:name', 'string', 'max:255'],
            'name.en'   => ['nullable', 'string', 'max:255'],
            'parent_id' => [
                'nullable',
                'integer',
                'exists:classifications,id',
                Rule::notIn([(int) $classificationId]),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.array'        => __('classification.name_array'),

            'name.ar.required'  => __('classification.name_ar_required'),
            'name.ar.string'    => __('classification.name_ar_string'),
            'name.ar.max'       => __('classification.name_ar_max'),

            'name.en.string'    => __('classification.name_en_string'),
            'name.en.max'       => __('classification.name_en_max'),

            'balance.numeric'   => __('classification.balance_numeric'),
            'balance.min'       => __('classification.balance_min'),

            'parent_id.integer' => __('classification.parent_id_integer'),
            'parent_id.exists'  => __('classification.parent_id_exists'),
            'parent_id.not_in'  => __('classification.parent_id_self'),
        ];
    }
}
