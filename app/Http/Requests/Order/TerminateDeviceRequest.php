<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TerminateDeviceRequest extends BaseRequest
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
            'account_id'  => [
                'required',
                'integer',
                'exists:device_accounts,id,deleted_at,NULL',
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'account_id'  => __('order.attributes.account_id'),
        ];
    }
}
