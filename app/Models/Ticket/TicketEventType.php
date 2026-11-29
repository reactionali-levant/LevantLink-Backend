<?php

namespace App\Models\Ticket;

use App\Models\Concerns\HasLocalizedJsonName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketEventType extends Model
{
    use HasLocalizedJsonName;

    protected $fillable = [
        'name',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class, 'event_type_id');
    }
}
