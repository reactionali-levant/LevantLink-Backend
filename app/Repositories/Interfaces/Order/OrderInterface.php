<?php

namespace App\Repositories\Interfaces\Order;

use App\Models\Order\Order;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;

interface OrderInterface extends BaseInterface
{
    public function getByCustomerId(int $customerId): Collection;
    public function getFiltered(array $filters = []): Collection;

    public function findLatestNonCancelledInstallationOrder(int $customerDeviceId): ?Order;

    public function hasOpenSuspendOrder(int $accountId, ?int $customerDeviceId): bool;

    public function hasOpenReactivationOrder(int $accountId): bool;
}
