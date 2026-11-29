<?php

namespace App\Http\Requests\Region;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreCityRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name"=> ["required","array"],
            "name.ar"=> ["required","string"],
            "name.en"=> ["required","string"],
            "code"=> ["required", "string"]
        ];
    }
}
