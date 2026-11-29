<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreTicketSubCategoryRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:ticket_categories,id,deleted_at,NULL'],
            'name'        => ['required', 'array'],
            'name.ar'     => ['required', 'string', 'max:255'],
            'name.en'     => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => __('ticket.category_id_required'),
            'category_id.exists'   => __('ticket.category_id_exists'),
            'name.required'        => __('ticket.name_required'),
            'name.array'           => __('ticket.name_array'),
            'name.ar.required'     => __('ticket.name_ar_required'),
            'name.ar.string'       => __('ticket.name_ar_string'),
            'name.ar.max'          => __('ticket.name_ar_max'),
            'name.en.string'       => __('ticket.name_en_string'),
            'name.en.max'          => __('ticket.name_en_max'),
        ];
    }
}
