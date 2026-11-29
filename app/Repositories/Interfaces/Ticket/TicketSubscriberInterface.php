<?php

namespace App\Repositories\Interfaces\Ticket;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Model;

interface TicketSubscriberInterface extends BaseInterface
{
    public function findForUser(int $userId, int $ticketId): ?Model;

    public function removeSubscription(int $userId, int $ticketId): bool;
}
