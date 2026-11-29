<?php

namespace App\Http\Requests\Service;

use App\Enums\ServiceTypeEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name"               => ["required", "array"],
            "name.ar"            => ["required", "string", "max:255"],
            "name.en"            => ["required", "string", "max:255"],
            "price"              => ["required", "numeric", "min:0"],
            "registration_price" => ["nullable", "numeric", "min:0"],
            "upgrade_fee"        => [
                "nullable",
                "numeric",
                "min:0",
            ],
            "downgrade_fee"      => [
                "nullable",
                "numeric",
                "min:0",
            ],
            "change_fee"         => [
                "nullable",
                "numeric",
                "min:0",
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'               => 'اسم الخدمة',
            'name.ar'            => 'اسم الخدمة بالعربية',
            'name.en'            => 'اسم الخدمة بالإنكليزية',
            'price'              => 'سعر الخدمة',
            'registration_price' => 'رسوم التسجيل',
            'upgrade_fee'        => 'رسوم الترقية',
            'downgrade_fee'      => 'رسوم التخفيض',
            'change_fee'         => 'رسوم التغيير',
        ];
    }
}
