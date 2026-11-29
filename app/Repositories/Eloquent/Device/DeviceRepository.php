<?php

namespace App\Repositories\Eloquent\Device;

use App\Enums\DeviceStatusEnum;
use App\Models\Device\Device;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Device\DeviceInterface;

class DeviceRepository extends BaseRepository implements DeviceInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(Device $device)
    {
        $this->setModel($device);
    }

    public function approveDevice(int $deviceId): Device
    {
        $this->update($deviceId, [
            'status' => DeviceStatusEnum::APPROVED->value,
        ]);
        return $this->findById($deviceId);
    }

    public function rejectDevice(int $deviceId): Device
    {
        $this->update($deviceId, [
            'status' => DeviceStatusEnum::REJECTED->value,
        ]);
        return $this->findById($deviceId);
    }

    public function getDeviceWithAccounts(int $deviceId): Device
    {
        return $this->findById($deviceId, ['*'], ['deviceAccounts']);
    }
}
