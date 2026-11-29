<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentRequest extends FormRequest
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
            'file'                  => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'], 
            'supplier_bill_id'     => ['nullable', 'exists:supplier_bills,id'],
            'daily_settlement_id'  => ['nullable', 'exists:supplier_daily_settlements,id'],
        ];
    }
}
