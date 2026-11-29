<?php

namespace App\Services\Ticket;

use App\Enums\TicketEventTypeEnum;
use App\Enums\TicketStatusEnum;
use App\Models\Department\Department;
use App\Models\Device\DeviceAccount;
use App\Models\Ticket\Ticket;
use App\Models\User\User;
use App\Repositories\Interfaces\Ticket\TicketEventInterface;
use App\Repositories\Interfaces\Ticket\TicketInterface;
use App\Repositories\Interfaces\Ticket\TicketSubscriberInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * @property TicketInterface $repository
 */
class TicketService extends BaseService
{
    public const DETAIL_RELATIONS = [
        'category',
        'subCategory',
        'department',
        'status',
        'owner',
        'customer',
        'customerDevice',
        'deviceAccount',
        'subscribers.user',
        'events.type',
        'events.initiator',
        'events.atInbox',
    ];

    public function __construct(
        TicketInterface $ticketInterface,
        protected TicketSubscriberInterface $subscriberRepository,
        protected TicketEventInterface $ticketEventRepository,
        protected TicketCategoryService $ticketCategoryService,
    ) {
        $this->setRepository($ticketInterface);
    }

    public function paginateTickets(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginateTickets($filters, [], $perPage);
    }

    public function ticketsForOwner(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->ticketsForOwner($userId, $filters, $perPage);
    }

    public function ticketsSubscribedTo(int $userId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->ticketsSubscribedTo($userId, $filters, $perPage);
    }

    public function ticketsForCustomer(int $customerId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->ticketsForCustomer($customerId, $filters, $perPage);
    }

    public function findWithDetails(int $id): ?Ticket
    {
        return $this->repository->findById($id, ['*'], self::DETAIL_RELATIONS);
    }

    public function departmentsForTicket(Ticket $ticket): Collection
    {
        return Department::query()
            ->where('id', '!=', $ticket->department_id)
            ->get();
    }

    public function createTicket(User $user, array $data): array
    {
        $department = Department::query()->find($data['department_id'] ?? null);

        if (! $department && ! empty($data['category_id'])) {
            $category = $this->ticketCategoryService->findById($data['category_id']);
            $department = $category?->department_id
                ? Department::query()->find($category->department_id)
                : null;
        }

        if (! $department) {
            return $this->fail(__('ticket.department_not_found'), 404);
        }

        if (! $department->manager_id) {
            return $this->fail(__('ticket.department_has_no_manager'));
        }

        $data = $this->syncDeviceFields($data);
        $data['department_id'] = $department->id;
        $data['owner_id'] = $department->manager_id;
        $data['status_id'] = TicketStatusEnum::OPEN->value;
        $data['seen'] = false;

        $ticket = DB::transaction(function () use ($data, $department, $user) {
            $ticket = $this->repository->create($data);

            foreach ($this->supervisorUserIds($department) as $subscriberId) {
                $this->ensureSubscribed($ticket->id, $subscriberId, $user->id);
            }

            $this->ticketEventRepository->create([
                'ticket_id'     => $ticket->id,
                'event_type_id' => TicketEventTypeEnum::OPEN->value,
                'initiator_id'  => $user->id,
                'to_inbox_id'   => $department->manager_id,
                'comment'       => $data['description'],
            ]);

            return $ticket;
        });

        return $this->ok($this->findWithDetails($ticket->id));
    }

    public function close(User $user, array $data): array
    {
        $ticket = $this->repository->findById($data['ticket_id']);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        if (! $this->isTicketSupervisor($user, $ticket)) {
            return $this->fail(__('ticket.only_supervisor_can_close'));
        }

        if (! $ticket->isOpen()) {
            return $this->fail(__('ticket.already_closed'));
        }

        DB::transaction(function () use ($data, $ticket, $user) {
            $this->repository->updateByModel($ticket, [
                'status_id' => TicketStatusEnum::CLOSED->value,
            ]);

            $this->ticketEventRepository->create([
                'ticket_id'     => $ticket->id,
                'initiator_id'  => $user->id,
                'event_type_id' => TicketEventTypeEnum::CLOSE->value,
                'comment'       => $data['comment'] ?? null,
            ]);
        });

        return $this->ok($this->findWithDetails($ticket->id));
    }

    public function forward(User $user, TicketEventTypeEnum $type, array $data): array
    {
        $ticket = $this->repository->findById($data['ticket_id']);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        if ($type === TicketEventTypeEnum::FORWARD
            && ! $this->isTicketSupervisor($user, $ticket)
            && (int) $user->id !== (int) $ticket->owner_id
        ) {
            return $this->fail(__('ticket.only_supervisor_or_owner_can_forward'));
        }

        if ($type === TicketEventTypeEnum::ASSIGN && ! $this->isTicketSupervisor($user, $ticket)) {
            return $this->fail(__('ticket.only_supervisor_can_assign'));
        }

        if (! $ticket->isOpen()) {
            return $this->fail(__('ticket.ticket_closed'));
        }

        $owner = $this->resolveTargetOwner($data);

        if (! $owner) {
            return $this->fail(__('ticket.target_owner_not_found'), 404);
        }

        if (! $owner->department_id) {
            return $this->fail(__('ticket.target_owner_has_no_department'));
        }

        DB::transaction(function () use ($data, $ticket, $type, $owner, $user) {
            $this->repository->updateByModel($ticket, [
                'owner_id'      => $owner->id,
                'department_id' => $owner->department_id,
                'seen'          => false,
            ]);

            $this->ticketEventRepository->create([
                'ticket_id'     => $ticket->id,
                'initiator_id'  => $user->id,
                'event_type_id' => $type->value,
                'comment'       => $data['comment'],
                'to_inbox_id'   => $owner->id,
            ]);

            $this->ensureSubscribed($ticket->id, $owner->id, $user->id);
        });

        return $this->ok($this->findWithDetails($ticket->id));
    }

    public function addComment(User $user, array $data): array
    {
        $ticket = $this->repository->findById($data['ticket_id']);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        $this->ticketEventRepository->create([
            'ticket_id'     => $ticket->id,
            'comment'       => $data['comment'] ?? null,
            'initiator_id'  => $user->id,
            'event_type_id' => TicketEventTypeEnum::COMMENT->value,
        ]);

        return $this->ok($this->findWithDetails($ticket->id));
    }

    public function reopen(User $user, array $data): array
    {
        $ticket = $this->repository->findById($data['ticket_id']);

        if (! $ticket) {
            return $this->fail(__('ticket.not_found'), 404);
        }

        if ($ticket->isOpen()) {
            return $this->fail(__('ticket.already_open'));
        }

        if (! $user->department_id) {
            return $this->fail(__('ticket.user_has_no_department'));
        }

        DB::transaction(function () use ($data, $ticket, $user) {
            $this->repository->updateByModel($ticket, [
                'status_id'     => TicketStatusEnum::OPEN->value,
                'department_id' => $user->department_id,
                'owner_id'      => $user->id,
                'seen'          => false,
            ]);

            $this->ticketEventRepository->create([
                'ticket_id'     => $ticket->id,
                'comment'       => $data['comment'] ?? null,
                'initiator_id'  => $user->id,
                'event_type_id' => TicketEventTypeEnum::REOPEN->value,
            ]);

            $this->ensureSubscribed($ticket->id, $user->id, $user->id);
        });

        return $this->ok($this->findWithDetails($ticket->id));
    }

    public function isTicketSupervisor(User $user, Ticket $ticket): bool
    {
        $ticket->loadMissing('department');

        if ($ticket->department && (int) $ticket->department->manager_id === (int) $user->id) {
            return true;
        }

        return $user->can('ticket-supervise')
            && (int) $user->department_id === (int) $ticket->department_id;
    }

    public function ensureSubscribed(int $ticketId, int $userId, ?int $addedById = null): void
    {
        $existing = $this->subscriberRepository->findForUser($userId, $ticketId);

        if ($existing) {
            return;
        }

        $this->subscriberRepository->create([
            'ticket_id'   => $ticketId,
            'user_id'     => $userId,
            'added_by_id' => $addedById,
        ]);
    }

    public function markTicketAsSeenIfOwner(int $ticketId, int $userId): bool
    {
        $ticket = $this->repository->findById($ticketId);

        if (! $ticket || (int) $ticket->owner_id !== $userId) {
            return false;
        }

        return $this->repository->updateByModel($ticket, ['seen' => true]);
    }

    private function supervisorUserIds(Department $department): array
    {
        $ids = User::query()
            ->where('department_id', $department->id)
            ->permission('ticket-supervise')
            ->pluck('id')
            ->all();

        if ($department->manager_id) {
            $ids[] = $department->manager_id;
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function resolveTargetOwner(array $data): ?User
    {
        if (! empty($data['department_id'])) {
            $department = Department::query()->find($data['department_id']);

            return $department?->manager_id
                ? User::query()->find($department->manager_id)
                : null;
        }

        return ! empty($data['to_inbox_id'])
            ? User::query()->find($data['to_inbox_id'])
            : null;
    }

    private function syncDeviceFields(array $data): array
    {
        if (! empty($data['device_account_id']) && empty($data['customer_device_id'])) {
            $account = DeviceAccount::query()->find($data['device_account_id']);

            if ($account) {
                $data['customer_device_id'] = $account->customer_device_id;
            }
        }

        return $data;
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
