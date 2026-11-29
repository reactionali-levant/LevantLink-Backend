<?php

namespace App\Services\Device;

use App\Models\Device\CustomerDevice;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CustomerDeviceInterface $repository
 */
class CustomerDeviceService extends BaseService
{
    /**
     * Create a new class instance.
     */
    public function __construct(CustomerDeviceInterface $customerDeviceInterface)
    {
        $this->setRepository($customerDeviceInterface);
    }

    public function assignToCustomer(array $data): CustomerDevice
    {
        return $this->repository->assignToCustomer($data);
    }

    public function updateStatus(Model $customerDevice, string $status): bool
    {
        return $this->repository->updateStatus($customerDevice->id, $status);
    }

    public function getOldDevicesList(int $perPage = 15)
    {
        return $this->repository->getOldDevices($perPage);
    }
}
