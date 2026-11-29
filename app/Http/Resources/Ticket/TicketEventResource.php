<?php

namespace App\Http\Resources\Ticket;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'      => $this->id,
            'type'    => $this->type?->name,
            'from'    => $this->initiator?->username,
            'to'      => $this->atInbox?->username,
            'comment' => $this->comment,
            'date'    => $this->created_at?->toDateTimeString(),
        ];
    }
}
