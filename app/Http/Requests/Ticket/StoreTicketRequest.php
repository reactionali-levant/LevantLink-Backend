<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Ticket\TicketSubCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class StoreTicketRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id'         => ['required', 'integer', 'exists:ticket_categories,id,deleted_at,NULL'],
            'sub_category_id'     => ['required', 'integer', 'exists:ticket_sub_categories,id,deleted_at,NULL'],
            'department_id'       => ['required', 'integer', 'exists:departments,id'],
            'title'               => ['required', 'string', 'min:3', 'max:255'],
            'description'         => ['required', 'string', 'min:3'],
            'customer_id'         => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'customer_device_id'  => ['nullable', 'integer', 'exists:customer_devices,id,deleted_at,NULL'],
            'device_account_id'   => ['nullable', 'integer', 'exists:device_accounts,id,deleted_at,NULL'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'             => __('ticket.title_required'),
            'title.string'               => __('ticket.title_string'),
            'title.min'                  => __('ticket.title_min'),
            'description.required'       => __('ticket.description_required'),
            'description.string'         => __('ticket.description_string'),
            'description.min'            => __('ticket.description_min'),
            'customer_id.required'       => __('ticket.customer_id_required'),
            'customer_id.exists'         => __('ticket.customer_id_exists'),
            'category_id.required'       => __('ticket.category_id_required'),
            'category_id.exists'         => __('ticket.category_id_exists'),
            'sub_category_id.required'   => __('ticket.sub_category_id_required'),
            'sub_category_id.exists'     => __('ticket.sub_category_id_exists'),
            'department_id.required'     => __('ticket.department_id_required'),
            'department_id.exists'       => __('ticket.department_id_exists'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $customerId = (int) $this->input('customer_id');
            $deviceId = $this->input('customer_device_id');
            $accountId = $this->input('device_account_id');
            $categoryId = (int) $this->input('category_id');
            $subCategoryId = $this->input('sub_category_id');

            if ($subCategoryId) {
                $subCategory = TicketSubCategory::query()->find($subCategoryId);
                if ($subCategory && (int) $subCategory->category_id !== $categoryId) {
                    $validator->errors()->add('sub_category_id', __('ticket.sub_category_id_exists'));
                }
            }

            if ($deviceId) {
                $device = CustomerDevice::query()->find($deviceId);
                if ($device && (int) $device->customer_id !== $customerId) {
                    $validator->errors()->add('customer_device_id', __('ticket.customer_device_mismatch'));
                }
            }

            if ($accountId) {
                $account = DeviceAccount::query()->find($accountId);
                if ($account && (int) $account->customer_id !== $customerId) {
                    $validator->errors()->add('device_account_id', __('ticket.device_account_mismatch'));
                }

                if ($account && $deviceId && (int) $account->customer_device_id !== (int) $deviceId) {
                    $validator->errors()->add('device_account_id', __('ticket.device_account_device_mismatch'));
                }
            }
        });
    }
}
