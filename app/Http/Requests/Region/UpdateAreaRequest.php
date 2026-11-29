<?php

namespace App\Http\Requests\Region;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateAreaRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'city_id' => ['sometimes', 'integer', 'exists:cities,id,deleted_at,NULL'],
            'name'  => ['sometimes', 'array'],
            'name.ar'  => ['sometimes', 'string', 'max:255'],
            'name.en'  => ['nullable', 'string', 'max:255'],
            "code" => ['nullable','string']
        ];
    }
}
