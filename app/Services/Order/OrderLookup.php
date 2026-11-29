<?php

namespace App\Services\Order;

use App\Models\Classification\Classification;
use App\Models\Order\Order;
use App\Models\User\Customer;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Repositories\Interfaces\User\CustomerInterface;
use Exception;

final class OrderLookup
{
    public function __construct(
        private readonly OrderInterface $repository,
        private readonly CustomerInterface $customerRepository,
    ) {}

    public function findOrderOrFail(int $orderId): Order
    {
        /** @var Order|null $order */
        $order = $this->repository->findById($orderId);
        if (! $order) {
            throw new Exception(__('order.not_found'));
        }

        return $order;
    }

    public function findCustomerOrFail(int $customerId, ?int $classificationId): Customer
    {
        if ($classificationId !== null) {
            $classification = Classification::find($classificationId);
            $agency = $classification?->scopedAgencies()->find($customerId);

            if (! $agency) {
                throw new Exception(__('order.agency_outside_classification'));
            }

            return $agency;
        }

        $customer = $this->customerRepository->findById($customerId);
        if (! $customer) {
            throw new Exception(__('order.customer_not_found'));
        }

        return $customer;
    }
}
