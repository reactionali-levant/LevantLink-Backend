<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class TicketForwardRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ticket_id'     => ['required', 'integer', 'exists:tickets,id'],
            'comment'       => ['required', 'string'],
            'department_id' => ['required_without:to_inbox_id', 'nullable', 'integer', 'exists:departments,id'],
            'to_inbox_id'   => ['required_without:department_id', 'nullable', 'integer', 'exists:users,id,deleted_at,NULL'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket_id.required'     => __('ticket.ticket_id_required'),
            'ticket_id.exists'       => __('ticket.ticket_id_exists'),
            'comment.required'       => __('ticket.comment_required'),
            'comment.string'         => __('ticket.comment_string'),
            'department_id.exists'   => __('ticket.department_id_exists'),
            'to_inbox_id.exists'     => __('ticket.to_inbox_id_exists'),
        ];
    }
}
