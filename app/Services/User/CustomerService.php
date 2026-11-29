<?php

namespace App\Services\User;

use App\Enums\CustomerTypeEnum;
use App\Enums\PaymentWayTypeEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Billing\Transaction;
use App\Models\Classification\Classification;
use App\Models\Order\Order;
use App\Models\Ticket\Ticket;
use App\Models\User\Customer;
use App\Repositories\Interfaces\User\CustomerInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * @property CustomerInterface $repository
 */
class CustomerService extends BaseService
{
    public function __construct(CustomerInterface $customerInterface)
    {
        $this->setRepository($customerInterface);
    }

    public function getPersonAndCompany(array $filters = [], array $relations = [], $columns = ['*'], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->getPersonAndCompany();
    }

    public function findByCustomerId(int $id): ?Model
    {
        return $this->repository->findById($id);
    }

    public function create(array $data): ?Model
    {
        if (($data['type'] ?? null) !== CustomerTypeEnum::GOVERNMENT_AGENCY->value
            && ($data['type'] ?? null) !== CustomerTypeEnum::GOVERNMENT_AGENCY) {
            return parent::create($data);
        }

        return DB::transaction(function () use ($data) {
            $classification = Classification::query()->lockForUpdate()->find($data['classification_id'] ?? null);
            if (! $classification || $classification->children()->exists()
                || ($classification->parent_id === null
                    && $classification->agency_structure !== Classification::AGENCIES_DIRECT)) {
                throw ValidationException::withMessages([
                    'classification_id' => __('classification.invalid_agency_registration'),
                ]);
            }

            return parent::create($data);
        });
    }

    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool
    {
        if (! array_key_exists('classification_id', $payload) && ! array_key_exists('type', $payload)) {
            return parent::update($modelId, $payload, $attribute, $options);
        }

        return DB::transaction(function () use ($modelId, $payload, $attribute, $options) {
            $customer = Customer::query()->where($attribute, $modelId)->lockForUpdate()->first();
            $agencyType = CustomerTypeEnum::GOVERNMENT_AGENCY;
            $requestedType = $payload['type'] ?? $customer?->type;
            $isAgency = $customer?->type === $agencyType;
            $willBeAgency = in_array($requestedType, [$agencyType, $agencyType->value], true);

            if ($customer && $willBeAgency !== $isAgency) {
                throw ValidationException::withMessages(['type' => __('customer.agency_type_immutable')]);
            }

            if ($isAgency && array_key_exists('classification_id', $payload)) {
                if ((string) $payload['classification_id'] !== (string) $customer->classification_id) {
                    throw ValidationException::withMessages(['classification_id' => __('customer.agency_classification_immutable')]);
                }
                unset($payload['classification_id']);
            }

            return parent::update($modelId, $payload, $attribute, $options);
        });
    }

    public function findByEmail(string $email): ?Model
    {
        return $this->repository->findByEmail($email);
    }

    public function findByMobile(string $mobile): ?Model
    {
        return $this->repository->findByMobile($mobile);
    }

    public function search(string $term): ?Model
    {
        return $this->repository->search($term);
    }

    public function getByAreaId(int $areaId): Collection
    {
        return $this->repository->getByAreaId($areaId);
    }

    public function getByType(CustomerTypeEnum $type): Collection
    {
        return $this->repository->getByType($type);
    }

    public function getWithArea(int $id): ?Model
    {
        return $this->repository->getWithArea($id);
    }

    public function getCustomerOrders(int $customerId): LengthAwarePaginator
    {
        return Order::where('customer_id', $customerId)
            ->with([
                'status',
                'invoice.items.service',
                'account',
                'customerDevice'
            ])
            ->latest()
            ->paginate(15);
    }

    public function getCustomerTickets(int $customerId, int $perPage = 15): LengthAwarePaginator
    {
        return Ticket::query()
            ->where('customer_id', $customerId)
            ->with(['category', 'subCategory', 'owner', 'customer', 'department', 'status', 'customerDevice', 'deviceAccount'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function rechargeBalance(
        Customer $customer,
        float $amount,
    ): Customer {
        if ($customer->type === CustomerTypeEnum::GOVERNMENT_AGENCY) {
            throw new InvalidArgumentException(__('customer.cannot_recharge_government_agency'));
        }


        return DB::transaction(function () use ($customer, $amount) {
            $lockedCustomer = Customer::where('id', $customer->id)
                ->lockForUpdate()
                ->first();

            $lockedCustomer->increment('balance', $amount);

            Transaction::create([
                'amount'         => $amount,
                'type'           => TransactionTypeEnum::CREDIT,
                'status'         => TransactionStatusEnum::COMPLETED,
                'customer_id'    => $lockedCustomer->id,
                'payment_way_id' => PaymentWayTypeEnum::CASH,
                'note' => __('customer.recharge_note', ['full_name' => $lockedCustomer->full_name])
            ]);

            return $lockedCustomer->fresh();
        });
    }
}
