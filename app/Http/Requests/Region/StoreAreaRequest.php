<?php

namespace App\Http\Requests\Region;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreAreaRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'city_id' => ['required', 'integer', 'exists:cities,id,deleted_at,NULL'],
            'name'  => ['required', 'array'],
            'name.ar'  => ['required', 'string', 'max:255'],
            'name.en'  => ['required', 'string', 'max:255'],
            "code" => ['nullable','string']
        ];
    }
}
