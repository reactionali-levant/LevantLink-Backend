<?php

namespace App\Http\Requests\Customer;

use App\Enums\CustomerRegistrationDeviceEnum;
use App\Enums\CustomerTypeEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class NewRegistrationRequest extends BaseRequest
{
    public function authorize(): bool
    {
        $device = $this->input('device');

        if (in_array($device, [
            CustomerRegistrationDeviceEnum::HAS_DEVICE->value,
            CustomerRegistrationDeviceEnum::PURCHASE_DEVICE->value,
        ], true)) {
            return $this->user()?->can('order-create') ?? false;
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $governmentType = CustomerTypeEnum::GOVERNMENT_AGENCY->value;
        $hasDevice = CustomerRegistrationDeviceEnum::HAS_DEVICE->value;
        $purchaseDevice = CustomerRegistrationDeviceEnum::PURCHASE_DEVICE->value;

        return [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required_unless:type,'.$governmentType,
                'nullable',
                'email',
                'max:255',
                'unique:customers,email',
            ],
            'mobile' => [
                'required_unless:type,'.$governmentType,
                'nullable',
                'string',
                'max:20',
                'unique:customers,mobile',
            ],
            'area_id' => ['required', 'integer', 'exists:areas,id,deleted_at,NULL'],
            'address' => [
                'required_unless:type,'.$governmentType,
                'nullable',
                'string',
                'max:500',
            ],
            'type' => ['required', Rule::enum(CustomerTypeEnum::class)],
            'classification_id' => [
                'required_if:type,'.$governmentType,
                'nullable',
                'integer',
                'exists:classifications,id',
            ],
            'device' => ['required', Rule::enum(CustomerRegistrationDeviceEnum::class)],

            'device_model_id' => [
                'required_if:device,'.$hasDevice,
                'nullable',
                'integer',
                'exists:device_models,id,deleted_at,NULL',
            ],
            'serial_number' => [
                'required_if:device,'.$hasDevice,
                'nullable',
                'string',
                'max:100',
                'unique:customer_devices,serial_number,NULL,id,deleted_at,NULL',
            ],

            'warehouse_id' => [
                'required_if:device,'.$purchaseDevice,
                'nullable',
                'integer',
                'exists:warehouses,id,deleted_at,NULL',
            ],
            'purchases' => [
                'required_if:device,'.$purchaseDevice,
                'nullable',
                'array',
                'min:1',
            ],
            'purchases.*.device_model_id' => ['required', 'integer', 'exists:device_models,id,deleted_at,NULL'],
            'purchases.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => __('customer.full_name_required'),
            'full_name.string' => __('customer.full_name_string'),
            'full_name.max' => __('customer.full_name_max'),

            'email.required_unless' => __('customer.email_required'),
            'email.email' => __('customer.email_invalid'),
            'email.max' => __('customer.email_max'),
            'email.unique' => __('customer.email_unique'),

            'mobile.required_unless' => __('customer.mobile_required'),
            'mobile.string' => __('customer.mobile_string'),
            'mobile.max' => __('customer.mobile_max'),
            'mobile.unique' => __('customer.mobile_unique'),

            'area_id.required' => __('customer.area_id_required'),
            'area_id.integer' => __('customer.area_id_integer'),
            'area_id.exists' => __('customer.area_id_exists'),

            'address.required_unless' => __('customer.address_required'),
            'address.string' => __('customer.address_string'),
            'address.max' => __('customer.address_max'),

            'type.required' => __('customer.type_required'),
            'type.enum' => __('customer.type_invalid'),

            'classification_id.required_if' => __('customer.classification_id_required'),
            'classification_id.integer' => __('customer.classification_id_integer'),
            'classification_id.exists' => __('customer.classification_id_exists'),

            'device.required' => __('customer.device_required'),
            'device.enum' => __('customer.device_invalid'),

            'device_model_id.required_if' => __('device.device_model_id_required'),
            'device_model_id.integer' => __('device.device_model_id_integer'),
            'device_model_id.exists' => __('device.device_model_id_exists'),

            'serial_number.required_if' => __('device.serial_number_required'),
            'serial_number.string' => __('device.serial_number_string'),
            'serial_number.max' => __('device.serial_number_max'),
            'serial_number.unique' => __('device.serial_number_unique'),

            'warehouse_id.required_if' => __('device.warehouse_id_required'),
            'warehouse_id.exists' => __('device.warehouse_id_exists'),

            'purchases.required_if' => __('order.purchases_cannot_be_empty'),
            'purchases.min' => __('order.purchases_cannot_be_empty'),
            'purchases.*.device_model_id.required' => __('device.device_model_id_required'),
            'purchases.*.device_model_id.exists' => __('device.device_model_id_exists'),
            'purchases.*.quantity.required' => __('customer.purchases_quantity_required'),
            'purchases.*.quantity.min' => __('customer.purchases_quantity_min'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['email', 'mobile', 'address'] as $field) {
            if ($this->exists($field) && $this->input($field) === '') {
                $normalized[$field] = null;
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }
}
