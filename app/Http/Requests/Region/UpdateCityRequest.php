<?php

namespace App\Http\Requests\Region;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateCityRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name"=> ["sometimes","array"],
            "name.ar"=> ["sometimes","string"],
            "name.en"=> ["nullable","string"],
            "code"=> ["nullable", "string"]
        ];
    }
}
