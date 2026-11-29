<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreTicketCategoryRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'name'          => ['required', 'array'],
            'name.ar'       => ['required', 'string', 'max:255'],
            'name.en'       => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'department_id.required' => __('ticket.department_id_required'),
            'department_id.exists'   => __('ticket.department_id_exists'),
            'name.required'          => __('ticket.name_required'),
            'name.array'             => __('ticket.name_array'),
            'name.ar.required'       => __('ticket.name_ar_required'),
            'name.ar.string'         => __('ticket.name_ar_string'),
            'name.ar.max'            => __('ticket.name_ar_max'),
            'name.en.string'         => __('ticket.name_en_string'),
            'name.en.max'            => __('ticket.name_en_max'),
        ];
    }
}
