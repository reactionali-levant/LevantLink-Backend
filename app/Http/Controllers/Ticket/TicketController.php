<?php

namespace App\Http\Controllers\Ticket;

use App\Enums\TicketEventTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\AddSubscriberRequest;
use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Http\Requests\Ticket\TicketActionRequest;
use App\Http\Requests\Ticket\TicketAssignRequest;
use App\Http\Requests\Ticket\TicketForwardRequest;
use App\Http\Resources\Department\DepartmentListResource;
use App\Http\Resources\Ticket\TicketDetailsResource;
use App\Http\Resources\Ticket\TicketResource;
use App\Models\Ticket\Ticket;
use App\Models\User\User;
use App\Services\Ticket\TicketService;
use App\Services\Ticket\TicketSubscriberService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function __construct(
        protected TicketService $ticketService,
        protected TicketSubscriberService $subscriberService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Ticket::filterKeys(),
            ['customer_id', 'owner_id', 'id']
        ));

        $tickets = $this->ticketService->paginateTickets(
            $filters,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketResource::collection($tickets),
            Ticket::getAvailableFilters(),
            __('ticket.fetched_successfully')
        );
    }

    public function myTickets(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Ticket::filterKeys(),
            ['customer_id', 'id']
        ));

        $tickets = $this->ticketService->ticketsForOwner(
            $this->authUser()->id,
            $filters,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketResource::collection($tickets),
            Ticket::getOwnerAvailableFilters(),
            __('ticket.fetched_successfully')
        );
    }

    public function subscribedTo(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Ticket::filterKeys(),
            ['customer_id', 'id']
        ));

        $tickets = $this->ticketService->ticketsSubscribedTo(
            $this->authUser()->id,
            $filters,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketResource::collection($tickets),
            Ticket::getAvailableFilters(),
            __('ticket.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $ticket = $this->ticketService->findWithDetails($id);

        if (! $ticket) {
            return $this->errorResponse(__('ticket.not_found'), 404);
        }

        $this->ticketService->markTicketAsSeenIfOwner($id, $this->authUser()->id);

        $ticket->refresh();
        $ticket->load(TicketService::DETAIL_RELATIONS);

        return $this->successResponse(
            TicketDetailsResource::make($ticket),
            __('ticket.details_fetched')
        );
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $result = $this->ticketService->createTicket($this->authUser(), $request->validated());

        return $this->workflowResponse($result, __('ticket.created_successfully'), 201);
    }

    public function close(TicketActionRequest $request): JsonResponse
    {
        $result = $this->ticketService->close($this->authUser(), $request->validated());

        return $this->workflowResponse($result, __('ticket.closed_successfully'));
    }

    public function forward(TicketForwardRequest $request): JsonResponse
    {
        $result = $this->ticketService->forward(
            $this->authUser(),
            TicketEventTypeEnum::FORWARD,
            $request->validated()
        );

        return $this->workflowResponse($result, __('ticket.forwarded_successfully'));
    }

    public function assign(TicketAssignRequest $request): JsonResponse
    {
        $result = $this->ticketService->forward(
            $this->authUser(),
            TicketEventTypeEnum::ASSIGN,
            $request->validated()
        );

        return $this->workflowResponse($result, __('ticket.assigned_successfully'));
    }

    public function addComment(TicketActionRequest $request): JsonResponse
    {
        $result = $this->ticketService->addComment($this->authUser(), $request->validated());

        return $this->workflowResponse($result, __('ticket.comment_added_successfully'));
    }

    public function reopen(TicketActionRequest $request): JsonResponse
    {
        $result = $this->ticketService->reopen($this->authUser(), $request->validated());

        return $this->workflowResponse($result, __('ticket.reopened_successfully'));
    }

    public function addSubscriber(AddSubscriberRequest $request): JsonResponse
    {
        $result = $this->subscriberService->add($this->authUser()->id, $request->validated());

        return $this->workflowResponse($result, __('ticket.subscriber_added_successfully'));
    }

    public function unsubscribe(int $id): JsonResponse
    {
        $result = $this->subscriberService->removeSubscription($this->authUser()->id, $id);

        return $this->workflowResponse($result, __('ticket.unsubscribed_successfully'));
    }

    public function departmentsForTicket(int $id): JsonResponse
    {
        $ticket = $this->ticketService->findById($id);

        if (! $ticket) {
            return $this->errorResponse(__('ticket.not_found'), 404);
        }

        $departments = $this->ticketService->departmentsForTicket($ticket);

        return $this->successResponse(
            DepartmentListResource::collection($departments),
            __('ticket.departments_fetched')
        );
    }

    private function authUser(): User
    {
        /** @var User $user */
        $user = auth()->user();

        return $user;
    }

    private function workflowResponse(array $result, string $successMessage, int $successCode = 200): JsonResponse
    {
        if (! ($result['success'] ?? false)) {
            return $this->errorResponse(
                $result['message'] ?? __('ticket.not_found'),
                $result['code'] ?? 400
            );
        }

        return $this->successResponse(
            TicketDetailsResource::make($result['data']),
            $successMessage,
            $successCode
        );
    }
}
