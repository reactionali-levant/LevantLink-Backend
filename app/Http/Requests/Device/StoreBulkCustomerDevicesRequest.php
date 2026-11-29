<?php

namespace App\Http\Requests\Device;

use App\Enums\DeviceStatusEnum;
use App\Http\Requests\BaseRequest;
use App\Models\Device\Device;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreBulkCustomerDevicesRequest extends BaseRequest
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
            'order_id'     => ['required', 'integer', 'exists:orders,id,deleted_at,NULL'],
            'device_ids'   => ['required', 'array', 'min:1'],
            'device_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:devices,id',
                'unique:customer_devices,device_id,NULL,id,deleted_at,NULL',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $isAvailable = Device::query()
                        ->whereKey($value)
                        ->where('status', DeviceStatusEnum::AVAILABLE->value)
                        ->exists();

                    if (! $isAvailable) {
                        $fail(__('order.device_is_not_available'));
                    }
                },
            ],
        ];
    }
}
