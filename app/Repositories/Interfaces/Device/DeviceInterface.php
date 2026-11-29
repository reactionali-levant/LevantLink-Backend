<?php

namespace App\Repositories\Interfaces\Device;

use App\Models\Device\Device;
use App\Repositories\Interfaces\BaseInterface;

interface DeviceInterface extends BaseInterface
{
    public function approveDevice(int $deviceId): Device;
    public function rejectDevice(int $deviceId): Device;
    public function getDeviceWithAccounts(int $deviceId): Device;
}
