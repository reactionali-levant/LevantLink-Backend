<?php

namespace App\Services\Device;

use App\Repositories\Interfaces\Device\DeviceModelInterface;
use App\Services\BaseService;

 class DeviceModelService extends BaseService
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceModelInterface $deviceModelInterface)
    {
        $this->setRepository($deviceModelInterface);
    }
}
