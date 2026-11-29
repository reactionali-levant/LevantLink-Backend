<?php

namespace App\Http\Requests\Device;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ActivateDeviceRequest extends BaseRequest
{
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
            'customer_device_id' => [
                'required',
                'integer',
                Rule::exists('customer_devices', 'id')->withoutTrashed()->where(function ($query) {
                    $query->where('status', CustomerDeviceStatusEnum::APPROVED->value);
                }),
            ],
            'subscription_id'    => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where(function ($query) {
                    $query->where('type', ServiceTypeEnum::SUBSCRIPTION->value);
                }),
            ],
            'alameen_code'       => ['required', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('alameen_code')) {
            $this->merge([
                'alameen_code' => trim((string) $this->input('alameen_code')),
            ]);
        }
    }

    public function messages(): array
    {
        return [
            'customer_device_id.exists' => 'جهاز العميل غير معتمد، أو أنه ما زال في حالة قيد الانتظار ويجب إكمال طلبه أولاً.',
        ];
    }
}
