<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierBillFromExtensionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $supplier = $this->user()?->supplier;

        if ($supplier) {
            $this->merge([
                'supplier_id' => $supplier->id,
            ]);
        }
    }
    public function rules(): array
    {
        return [
            'supplier_id'         => ['required', 'exists:suppliers,id,deleted_at,NULL'],
            'starlink_acc_number' => ['required', 'string', 'max:255'],
            'real_total'          => ['required', 'numeric', 'min:0'],
            'starlink_currency'   => ['required', 'string', 'max:10'],
            'operation_type'      => ['nullable', 'string', 'max:255'],
            'notes'               => ['nullable', 'string', 'max:500'],
        ];
    }
}
