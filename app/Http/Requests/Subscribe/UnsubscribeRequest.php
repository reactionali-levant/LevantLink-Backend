<?php

namespace App\Http\Requests\Subscribe;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UnsubscribeRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'service_id'  => ['required', 'integer', 'exists:services,id'],
        ];
    }
}
