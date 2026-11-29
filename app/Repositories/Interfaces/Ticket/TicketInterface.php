<?php

namespace App\Repositories\Interfaces\Ticket;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TicketInterface extends BaseInterface
{
    public function ticketsForOwner(int $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function ticketsSubscribedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function ticketsForCustomer(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator;

    public function paginateTickets(array $filters = [], array $relations = [], int $perPage = 15): LengthAwarePaginator;
}
