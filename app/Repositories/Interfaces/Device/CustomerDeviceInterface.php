<?php

namespace App\Repositories\Interfaces\Device;

use App\Models\Device\CustomerDevice;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CustomerDeviceInterface extends BaseInterface
{
    public function assignToCustomer(array $data): CustomerDevice;

    public function updateStatus(int $customerDeviceId, string $status): bool;

    public function getOldDevices(int $perPage = 15): LengthAwarePaginator;
}
