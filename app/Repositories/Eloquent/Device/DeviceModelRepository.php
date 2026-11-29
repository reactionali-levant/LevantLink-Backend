<?php

namespace App\Repositories\Eloquent\Device;

use App\Models\Device\DeviceModel;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Device\DeviceModelInterface;

class DeviceModelRepository extends BaseRepository implements DeviceModelInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceModel $deviceModel)
    {
        $this->setModel($deviceModel);
    }
}
