<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class TicketActionRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'comment'   => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket_id.required' => __('ticket.ticket_id_required'),
            'ticket_id.exists'   => __('ticket.ticket_id_exists'),
            'comment.string'     => __('ticket.comment_string'),
        ];
    }
}
