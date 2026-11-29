<?php

namespace App\Repositories\Eloquent\Ticket;

use App\Models\Ticket\TicketEvent;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Ticket\TicketEventInterface;

class TicketEventRepository extends BaseRepository implements TicketEventInterface
{
    public function __construct(TicketEvent $event)
    {
        $this->setModel($event);
    }
}
