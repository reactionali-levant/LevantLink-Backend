<?php

namespace App\Http\Requests\Service;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChangeServiceRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id'    => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'new_service_id' => ['required', 'integer', 'exists:services,id'],
        ];
    }
}
