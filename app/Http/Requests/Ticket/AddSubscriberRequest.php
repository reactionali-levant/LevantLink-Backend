<?php

namespace App\Http\Requests\Ticket;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class AddSubscriberRequest extends BaseRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ticket_id' => ['required', 'integer', 'exists:tickets,id'],
            'user_id'   => ['required', 'integer', 'exists:users,id,deleted_at,NULL'],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket_id.required' => __('ticket.ticket_id_required'),
            'ticket_id.exists'   => __('ticket.ticket_id_exists'),
            'user_id.required'   => __('ticket.user_id_required'),
            'user_id.exists'     => __('ticket.user_id_exists'),
        ];
    }
}
