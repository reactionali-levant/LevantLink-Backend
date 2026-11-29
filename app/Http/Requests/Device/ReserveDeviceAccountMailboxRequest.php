<?php

namespace App\Http\Requests\Device;

use App\Http\Requests\BaseRequest;

class ReserveDeviceAccountMailboxRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'billing_day' => ['required', 'integer', 'between:1,31'],
            'billing_account' => ['prohibited'],
        ];
    }
}
