<?php

namespace App\Http\Requests\Invoice;

use App\Enums\InvoiceDiscountTypeEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddDiscountRequest extends FormRequest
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
            'type'   => ['required', 'string', Rule::enum(InvoiceDiscountTypeEnum::class)],
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
