<?php

namespace App\Http\Requests\Supplier;

use App\Enums\BillingCycleEnum;
use App\Enums\OperationTypeEnum;
use App\Enums\SupplierBillStatusEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreSupplierBillRequest extends FormRequest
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
            'supplier_id'         => ['required', 'integer', 'exists:suppliers,id,deleted_at,NULL'],
            'starlink_acc_number' => ['required', 'string', 'max:255'],
            'real_total'          => ['required', 'numeric', 'min:0'],
            'starlink_currency'   => ['required', 'string', 'max:10'],
            'billing_cycle'       => ['required', new Enum(BillingCycleEnum::class)],
            'operation_type'      => ['required', new Enum(OperationTypeEnum::class)],
            'status'              => ['nullable', new Enum(SupplierBillStatusEnum::class)],
            'notes'               => ['nullable', 'string'],
        ];
    }
}
