<?php

namespace App\Repositories\Eloquent\Ticket;

use App\Models\Ticket\TicketSubscriber;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Ticket\TicketSubscriberInterface;
use Illuminate\Database\Eloquent\Model;

class TicketSubscriberRepository extends BaseRepository implements TicketSubscriberInterface
{
    public function __construct(TicketSubscriber $subscriber)
    {
        $this->setModel($subscriber);
    }

    public function findForUser(int $userId, int $ticketId): ?Model
    {
        return $this->model
            ->where('user_id', $userId)
            ->where('ticket_id', $ticketId)
            ->first();
    }

    public function removeSubscription(int $userId, int $ticketId): bool
    {
        return (bool) $this->model
            ->where('user_id', $userId)
            ->where('ticket_id', $ticketId)
            ->delete();
    }
}
