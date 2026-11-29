<?php

namespace App\Repositories\Eloquent\Ticket;

use App\Enums\TicketStatusEnum;
use App\Models\Ticket\Ticket;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Ticket\TicketInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class TicketRepository extends BaseRepository implements TicketInterface
{
    public function __construct(Ticket $ticket)
    {
        $this->setModel($ticket);
    }

    public function paginateTickets(array $filters = [], array $relations = [], int $perPage = 15): LengthAwarePaginator
    {
        $relations = $relations ?: $this->listRelations();

        return $this->ticketQuery($filters, $relations)->paginate($perPage);
    }

    public function ticketsForOwner(int $ownerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->ticketQuery($filters, $this->listRelations())
            ->where('owner_id', $ownerId)
            ->where('status_id', TicketStatusEnum::OPEN->value)
            ->paginate($perPage);
    }

    public function ticketsSubscribedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->ticketQuery($filters, $this->listRelations())
            ->whereHas('subscribers', fn ($q) => $q->where('user_id', $userId))
            ->paginate($perPage);
    }

    public function ticketsForCustomer(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->ticketQuery($filters, $this->listRelations())
            ->where('customer_id', $customerId)
            ->paginate($perPage);
    }

    private function ticketQuery(array $filters, array $relations)
    {
        $query = $this->model
            ->newQuery()
            ->with($relations)
            ->orderByDesc('id');

        if (method_exists($this->model, 'scopeFilter')) {
            $query->filter($filters);
        }

        return $query;
    }

    private function listRelations(): array
    {
        return ['category', 'subCategory', 'owner', 'customer', 'department', 'status', 'customerDevice', 'deviceAccount'];
    }
}
