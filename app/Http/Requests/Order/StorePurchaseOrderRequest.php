<?php

namespace App\Http\Requests\Order;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseOrderRequest extends BaseRequest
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
            'classification_id' => ['sometimes', 'required', 'integer', 'exists:classifications,id'],
            'customer_id'           => ['required', 'integer', 'exists:customers,id,deleted_at,NULL'],
            'warehouse_id'          => ['required', 'integer', 'exists:warehouses,id,deleted_at,NULL'],
            'purchases'             => ['required', 'array', 'min:1'],
            'purchases.*.device_model_id' => ['required', 'integer', 'exists:device_models,id,deleted_at,NULL'],
            'purchases.*.quantity'  => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required'           => 'معرف العميل مطلوب.',
            'customer_id.exists'             => 'العميل المحدد غير موجود.',
            'warehouse_id.required'          => 'حقل المستودع مطلوب لإتمام الطلب.',
            'warehouse_id.exists'            => 'المستودع المحدد غير موجود.',
            'purchases.required'             => 'يجب إضافة جهاز واحد على الأقل للشراء.',
            'purchases.min'                  => 'يجب تحديد عنصر شراء واحد على الأقل.',
            'purchases.*.device_model_id.required' => 'نوع الجهاز مطلوب.',
            'purchases.*.device_model_id.exists'   => 'الجهاز المحدد غير موجود.',
            'purchases.*.quantity.required'  => 'يجب تحديد عدد الأجهزة المطلوبة.',
            'purchases.*.quantity.min'       => 'يجب أن يكون عدد الأجهزة المطلوبة واحد على الأقل.',
        ];
    }
}
