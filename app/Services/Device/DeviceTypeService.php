<?php

namespace App\Services\Device;

use App\Repositories\Interfaces\Device\DeviceTypeInterface;
use App\Services\BaseService;

class DeviceTypeService extends BaseService
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceTypeInterface $deviceTypeInterface)
    {
        $this->setRepository($deviceTypeInterface);
    }
}
