<?php

namespace App\Http\Controllers\User;

use App\Enums\CustomerTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\NewRegistrationRequest;
use App\Http\Requests\Customer\RechargeCustomerBalanceRequest;
use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Http\Resources\Customer\CustomerResource;
use App\Http\Resources\Customer\CustomerTypeResource;
use App\Http\Resources\Order\OrderResource;
use App\Http\Resources\Ticket\TicketResource;
use App\Models\Ticket\Ticket;
use App\Models\User\Customer;
use App\Services\User\CustomerRegistrationService;
use App\Services\User\CustomerService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function __construct(
        protected CustomerService $customerService,
        protected CustomerRegistrationService $customerRegistrationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(array_merge(
            Customer::filterKeys(),
            ['with_area', 'with_device_accounts']
        ));

        $relations = ['area'];

        $customers = $this->customerService->getPersonAndCompany(
            $filters,
            $relations,
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            CustomerResource::collection($customers),
            Customer::getAvailableFilters(),
            __('customer.fetched_successfully')
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $customer = $this->customerService->findByCustomerId($id);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        if ($request->boolean('with_services')) {
            $customer->load('services');
        }

        $customer->load('area');
        if ($customer->type === CustomerTypeEnum::GOVERNMENT_AGENCY) {
            $customer->load('classification.parent');
        }
        return $this->successResponse(CustomerResource::make($customer), __('customer.details_fetched'));
    }

    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string'],
        ]);

        $customer = $this->customerService->search($validated['search']);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        if ($request->boolean('with_area')) {
            $customer->load('area');
        }

        if ($request->boolean('with_services')) {
            $customer->load('services');
        }

        if ($request->boolean('with_classification')) {
            $customer->load('classification');
        }

        if ($request->boolean('with_device_accounts')) {
            $customer->load('deviceAccounts');
        }

        return $this->successResponse(CustomerResource::make($customer), __('customer.details_fetched'));
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->create($request->validated());

        return $this->successResponse(CustomerResource::make($customer), __('customer.created_successfully'), 201);
    }

    public function newRegistration(NewRegistrationRequest $request): JsonResponse
    {
        try {
            $result = $this->customerRegistrationService->register($request->validated());

            return $this->successResponse([
                'customer' => CustomerResource::make($result['customer']),
                'order' => $result['order'] ? OrderResource::make($result['order']) : null,
            ], __('customer.registered_successfully'), 201);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            return $this->errorResponse($e->getMessage(), 422);
        }
    }

    public function update(UpdateCustomerRequest $request, int $id): JsonResponse
    {
        $customer = $this->customerService->findById($id);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        $this->customerService->update($id, $request->validated());

        $customer->refresh();

        return $this->successResponse(CustomerResource::make($customer), __('customer.updated_successfully'));
    }

    public function destroy(int $id): JsonResponse
    {
        $customer = $this->customerService->findById($id);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        $this->customerService->deleteById($id);

        return $this->successResponse(null, __('customer.deleted_successfully'));
    }

    public function customerTypes(): JsonResponse
    {
        $types = CustomerTypeEnum::cases();

        return $this->successResponse(
            CustomerTypeResource::collection($types),
            __('customer.types_fetched_successfully'),
        );
    }

    public function getOrders(int $customerId): JsonResponse
    {
        $customer = $this->customerService->findById($customerId);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        $orders = $this->customerService->getCustomerOrders($customerId);

        return $this->sendResponseWithPaginate(
            OrderResource::collection($orders),
            __('order.fetched_successfully')
        );
    }

    public function getTickets(Request $request, int $customerId): JsonResponse
    {
        $customer = $this->customerService->findById($customerId);

        if (! $customer) {
            return $this->errorResponse(__('customer.not_found'), 404);
        }

        $tickets = $this->customerService->getCustomerTickets(
            $customerId,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            TicketResource::collection($tickets),
            Ticket::getAvailableFilters(),
            __('ticket.fetched_successfully')
        );
    }

    public function recharge(RechargeCustomerBalanceRequest $request, Customer $customer): JsonResponse
    {
        $updatedCustomer = $this->customerService->rechargeBalance(
            customer: $customer,
            amount: (float) $request->validated('amount'),
        );

        return $this->successResponse(
            CustomerResource::make($updatedCustomer),
            __('classification.recharged_successfully')
        );
    }
}
