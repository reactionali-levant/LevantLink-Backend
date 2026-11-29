<?php

namespace App\Services\Service;

use App\Models\User\Customer;
use App\Repositories\Interfaces\Service\ServiceInterface;
use App\Repositories\Interfaces\User\CustomerInterface;
use App\Services\BaseService;
use Exception;
use Illuminate\Support\Facades\DB;

class SubscriptionService extends BaseService
{
    public function __construct(
        protected CustomerInterface $customerRepository,
        protected ServiceInterface $serviceRepository,
    ) {}

    public function subscribe(int $customerId, int $serviceId): Customer
    {
        return DB::transaction(function () use ($customerId, $serviceId) {
            $customer = $this->customerRepository->findById($customerId);
            $service  = $this->serviceRepository->findById($serviceId);

            if (! $customer) {
                throw new Exception(__('subscription.customer_not_found'));
            }

            if (! $service) {
                throw new Exception(__('subscription.service_not_found'));
            }

            $alreadySubscribed = $customer->services()
                ->where('service_id', $serviceId)
                ->wherePivot('status', 'active')
                ->exists();

            if ($alreadySubscribed) {
                throw new Exception(__('subscription.already_subscribed'));
            }

            if ($customer->balance < $service->price) {
                throw new Exception(__('subscription.insufficient_balance_subscribe'));
            }

            $customer->decrement('balance', $service->price);

            $customer->services()->syncWithoutDetaching([
                $serviceId => ['status' => 'active']
            ]);

            return $customer->load('services');
        });
    }

    public function changeService(int $customerId, int $newServiceId): Customer
    {
        return DB::transaction(function () use ($customerId, $newServiceId) {
            $customer = $this->customerRepository->findById($customerId);

            if (! $customer) {
                throw new Exception(__('subscription.customer_not_found'));
            }

            $currentService = $customer->services()->wherePivot('status', 'active')->first();

            if (! $currentService) {
                throw new Exception(__('subscription.no_active_subscription'));
            }

            if ($currentService->id === $newServiceId) {
                throw new Exception(__('subscription.already_subscribed'));
            }

            $newService = $this->serviceRepository->findById($newServiceId);

            if (! $newService) {
                throw new Exception(__('subscription.new_service_not_found'));
            }

            $oldPrice = (float) $currentService->price;
            $newPrice = (float) $newService->price;

            if ($newPrice > $oldPrice) {
                $priceDifference = $newPrice - $oldPrice;
                $totalDeduction  = $priceDifference + (float) $newService->upgrade_fee;

                if ($customer->balance < $totalDeduction) {
                    throw new Exception(__('subscription.insufficient_balance_upgrade', [
                        'amount' => number_format($totalDeduction, 2)
                    ]));
                }

                $customer->decrement('balance', $totalDeduction);
            } else {
                $downgradeFee = (float) $newService->downgrade_fee;

                if ($customer->balance < $downgradeFee) {
                    throw new Exception(__('subscription.insufficient_balance_downgrade', [
                        'fee' => number_format($downgradeFee, 2)
                    ]));
                }

                $customer->decrement('balance', $downgradeFee);
            }

            $customer->services()->sync([
                $newServiceId => ['status' => 'active']
            ]);

            return $customer->load('services');
        });
    }

    public function unsubscribe(int $customerId, int $serviceId): Customer
    {
        return DB::transaction(function () use ($customerId, $serviceId) {
            $customer = $this->customerRepository->findById($customerId);

            if (! $customer) {
                throw new Exception(__('subscription.customer_not_found'));
            }

            $activeService = $customer->services()
                ->where('service_id', $serviceId)
                ->wherePivot('status', 'active')
                ->first();

            if (! $activeService) {
                throw new Exception(__('subscription.not_subscribed_active'));
            }

            $customer->services()->updateExistingPivot($serviceId, [
                'status' => 'disabled'
            ]);

            return $customer->load('services');
        });
    }
}