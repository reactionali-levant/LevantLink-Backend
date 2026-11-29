<?php

namespace App\Http\Requests\Customer;

use App\Enums\CustomerTypeEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreCustomerRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', 'unique:customers,email'],
            'mobile'    => ['required', 'string', 'max:20', 'unique:customers,mobile'],
            'area_id'   => ['required', 'integer', 'exists:areas,id,deleted_at,NULL'],
            'address'           => ['nullable', 'string', 'max:500'],
            'type'              => ['required', Rule::enum(CustomerTypeEnum::class)],
            'classification_id' => [
                'required_if:type,' . CustomerTypeEnum::GOVERNMENT_AGENCY->value,
                'nullable',
                'integer',
                'exists:classifications,id',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => __('customer.full_name_required'),
            'full_name.string'   => __('customer.full_name_string'),
            'full_name.max'      => __('customer.full_name_max'),

            'email.required'     => __('customer.email_required'),
            'email.email'        => __('customer.email_invalid'),
            'email.max'          => __('customer.email_max'),
            'email.unique'       => __('customer.email_unique'),

            'mobile.required'    => __('customer.mobile_required'),
            'mobile.string'      => __('customer.mobile_string'),
            'mobile.max'         => __('customer.mobile_max'),
            'mobile.unique'      => __('customer.mobile_unique'),

            'area_id.required'   => __('customer.area_id_required'),
            'area_id.integer'    => __('customer.area_id_integer'),
            'area_id.exists'     => __('customer.area_id_exists'),

            'address.string'     => __('customer.address_string'),
            'address.max'        => __('customer.address_max'),

            'type.required'                 => __('customer.type_required'),
            'type.enum'                     => __('customer.type_invalid'),

            'classification_id.required_if' => __('customer.classification_id_required'),
            'classification_id.integer'     => __('customer.classification_id_integer'),
            'classification_id.exists'      => __('customer.classification_id_exists'),
        ];
    }
}
