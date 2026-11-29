<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class TicketAssignRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ticket_id'   => ['required', 'integer', 'exists:tickets,id'],
            'comment'     => ['required', 'string'],
            'to_inbox_id' => ['required', 'integer', 'exists:users,id,deleted_at,NULL'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket_id.required'   => __('ticket.ticket_id_required'),
            'ticket_id.exists'     => __('ticket.ticket_id_exists'),
            'comment.required'     => __('ticket.comment_required'),
            'comment.string'       => __('ticket.comment_string'),
            'to_inbox_id.required' => __('ticket.to_inbox_id_required'),
            'to_inbox_id.exists'   => __('ticket.to_inbox_id_exists'),
        ];
    }
}
