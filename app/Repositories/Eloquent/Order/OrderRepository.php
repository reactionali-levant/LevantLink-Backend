<?php

namespace App\Repositories\Eloquent\Order;

use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Order\Order;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Order\OrderInterface;
use Illuminate\Database\Eloquent\Collection;

class OrderRepository extends BaseRepository implements OrderInterface
{
    public function __construct(Order $order)
    {
        $this->setModel($order);
    }

    public function getByCustomerId(int $customerId): Collection
    {
        return $this->model->newQuery()
            ->where('customer_id', $customerId)
            ->with(['orderType', 'status', 'invoice', 'account', 'customer'])
            ->get();
    }

    public function getFiltered(array $filters = []): Collection
    {
        return $this->model->newQuery()
            ->filter($filters)
            ->with(['orderType', 'status', 'invoice', 'account', 'customer'])
            ->get();
    }

    public function findLatestNonCancelledInstallationOrder(int $customerDeviceId): ?Order
    {
        return $this->model->newQuery()
            ->where('customer_device_id', $customerDeviceId)
            ->where('order_type_id', StaticOrderTypeEnum::INSTALLATION->value)
            ->where('status_id', '!=', OrderStatusEnum::CANCELLED->value)
            ->latest('id')
            ->first();
    }

    public function hasOpenSuspendOrder(int $accountId, ?int $customerDeviceId): bool
    {
        return $this->model->newQuery()
            ->where('order_type_id', StaticOrderTypeEnum::SUSPEND->value)
            ->whereNotIn('status_id', [
                OrderStatusEnum::COMPLETED->value,
                OrderStatusEnum::CANCELLED->value,
            ])
            ->where(function ($query) use ($accountId, $customerDeviceId) {
                $query->where('account_id', $accountId);

                if ($customerDeviceId) {
                    $query->orWhere('customer_device_id', $customerDeviceId);
                }
            })
            ->exists();
    }

    public function hasOpenReactivationOrder(int $accountId): bool
    {
        return $this->model->newQuery()
            ->where('account_id', $accountId)
            ->where('order_type_id', StaticOrderTypeEnum::REACTIVATION->value)
            ->whereNotIn('status_id', [
                OrderStatusEnum::COMPLETED->value,
                OrderStatusEnum::CANCELLED->value,
            ])
            ->exists();
    }
}
