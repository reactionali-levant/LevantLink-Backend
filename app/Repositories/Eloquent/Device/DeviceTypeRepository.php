<?php

namespace App\Repositories\Eloquent\Device;

use App\Models\Device\DeviceType;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Device\DeviceTypeInterface;

class DeviceTypeRepository extends BaseRepository implements DeviceTypeInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceType $deviceType)
    {
        $this->setModel($deviceType);
    }
}
