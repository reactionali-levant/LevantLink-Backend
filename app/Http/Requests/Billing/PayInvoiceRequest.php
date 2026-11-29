<?php

namespace App\Http\Requests\Billing;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PayInvoiceRequest extends BaseRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'invoice_id' => $this->route('id'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'invoice_id'     => ['required', 'integer', 'exists:invoices,id,deleted_at,NULL'],
            'payment_way_id' => ['required', 'integer', 'exists:payment_ways,id,deleted_at,NULL'],
            'note'           => ['nullable','string','max:550'],
            'real_total' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'invoice_id.required'     => __('invoice.invoice_id_required'),
            'invoice_id.integer'      => __('invoice.invoice_id_integer'),
            'invoice_id.exists'       => __('invoice.invoice_not_found_or_already_paid'),
            'payment_way_id.required' => __('invoice.payment_way_required'),
            'payment_way_id.integer'  => __('invoice.payment_way_integer'),
            'payment_way_id.exists'   => __('invoice.payment_way_invalid'),
            'note.max'                => __('invoice.note_max_550'),
            'cancel_note.max'         => __('invoice.cancel_note_max_550'),
            'real_total.numeric'      => __('invoice.real_total_numeric'),
            'real_total.min'          => __('invoice.real_total_min'),
        ];
    }
}
