<?php

namespace App\Http\Requests\Service;

use App\Enums\ServiceTypeEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateServiceRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        $service = $this->route('service') ?? $this->route('id');
        $currentType = is_object($service) ? $service->type?->value ?? $service->type : null;
        $type = $this->input('type', $currentType);

        if ($type === ServiceTypeEnum::SYSTEM->value) {
            $this->merge([
                'upgrade_fee'   => 0,
                'downgrade_fee' => 0,
                'change_fee'    => 0,
            ]);
        }
    }

    public function rules(): array
    {
        $service = $this->route('service') ?? $this->route('id');
        $currentType = is_object($service) ? $service->type?->value ?? $service->type : null;

        $type = $this->input('type', $currentType);

        return [
            "type"               => ["sometimes", Rule::enum(ServiceTypeEnum::class)],
            "name"               => ["sometimes", "array"],
            "name.ar"            => ["sometimes", "string", "max:255"],
            "name.en"            => ["sometimes", "string", "max:255"],
            "price"              => ["sometimes", "numeric", "min:0"],
            'update_pending_invoices' => ['sometimes', 'boolean'],
            "registration_price" => ["nullable", "numeric", "min:0"],
            "upgrade_fee"        => [
                Rule::excludeIf(fn() => $type === ServiceTypeEnum::SYSTEM->value),
                "nullable",
                "numeric",
                "min:0",
            ],
            "downgrade_fee"      => [
                Rule::excludeIf(fn() => $type === ServiceTypeEnum::SYSTEM->value),
                "nullable",
                "numeric",
                "min:0",
            ],
            "change_fee"         => [
                Rule::excludeIf(fn() => $type === ServiceTypeEnum::SYSTEM->value),
                "nullable",
                "numeric",
                "min:0",
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'type'               => 'نوع الخدمة',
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
