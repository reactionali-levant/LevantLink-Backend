<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class AssignDeviceAccountRequest extends BaseRequest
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
            'customer_id'        => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'customer_device_id' => [
                'required',
                'integer',
                Rule::exists('customer_devices', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('customer_id', $this->input('customer_id'));
                }),
            ],
            'expiry'             => ['required', 'date', 'after_or_equal:today'],
            'join_date'          => ['nullable', 'date', 'before_or_equal:expiry'],
        ];
    }
}