<?php

namespace App\Services\Ticket;

use App\Enums\TicketStatusEnum;
use App\Repositories\Interfaces\Ticket\TicketInterface;
use App\Repositories\Interfaces\Ticket\TicketSubscriberInterface;
use App\Services\BaseService;

/**
 * @property TicketSubscriberInterface $repository
 */
class TicketSubscriberService extends BaseService
{
    public function __construct(
        TicketSubscriberInterface $subscriberInterface,
        protected TicketInterface $ticketRepository,
        protected TicketService $ticketService,
    ) {
        $this->setRepository($subscriberInterface);
    }

    public function add(int $addedById, array $data): array
    {
        $ticket = $this->ticketRepository->findById($data['ticket_id']);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        $existing = $this->repository->findForUser($data['user_id'], $ticket->id);

        if ($existing) {
            return $this->fail(__('ticket.already_subscribed'));
        }

        $this->repository->create([
            'ticket_id'   => $ticket->id,
            'user_id'     => $data['user_id'],
            'added_by_id' => $addedById,
        ]);

        return $this->ok($this->ticketService->findWithDetails($ticket->id));
    }

    public function removeSubscription(int $authUserId, int $ticketId): array
    {
        $ticket = $this->ticketRepository->findById($ticketId);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        if ((int) $ticket->status_id === TicketStatusEnum::CLOSED->value) {
            return $this->fail(__('ticket.cannot_unsubscribe_closed'));
        }

        $subscription = $this->repository->findForUser($authUserId, $ticketId);

        if (! $subscription) {
            return $this->fail(__('ticket.subscription_not_found'), 404);
        }

        $this->repository->removeSubscription($authUserId, $ticketId);

        return $this->ok($this->ticketService->findWithDetails($ticketId));
    }

    private function ok(mixed $data): array
    {
        return ['success' => true, 'data' => $data];
    }

    private function fail(string $message, int $code = 400): array
    {
        return ['success' => false, 'message' => $message, 'code' => $code];
    }
}
