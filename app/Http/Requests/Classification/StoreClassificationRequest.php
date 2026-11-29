<?php

namespace App\Http\Requests\Classification;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreClassificationRequest extends BaseRequest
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
            'name'      => ['required', 'array'],
            'name.ar'   => ['required', 'string', 'max:255'],
            'name.en'   => ['nullable', 'string', 'max:255'],
            'parent_id' => ['nullable', 'integer', 'exists:classifications,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'     => __('classification.name_required'),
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
        ];
    }
}
