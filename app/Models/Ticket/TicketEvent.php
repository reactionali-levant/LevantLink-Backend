<?php

namespace App\Models\Ticket;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEvent extends Model
{
    protected $fillable = [
        'ticket_id',
        'event_type_id',
        'initiator_id',
        'to_inbox_id',
        'comment',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(TicketEventType::class, 'event_type_id');
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiator_id')->withTrashed();
    }

    public function atInbox(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_inbox_id')->withTrashed();
    }
}
