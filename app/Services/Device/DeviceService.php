<?php

namespace App\Services\Device;

use App\Enums\DeviceStatusEnum;
use App\Models\Device\Device;
use App\Repositories\Interfaces\Device\DeviceInterface;
use App\Services\BaseService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * @property DeviceInterface $repository
 */
class DeviceService extends BaseService
{
    public function __construct(DeviceInterface $deviceInterface)
    {
        $this->setRepository($deviceInterface);
    }

    public function createBulk(array $devicesData, int $createdById): Collection
    {
        return DB::transaction(function () use ($devicesData, $createdById) {
            $createdDevices = collect();

            foreach ($devicesData as $deviceData) {
                $data = array_merge($deviceData, [
                    'created_by_id' => $createdById,
                ]);

                $createdDevices->push($this->create($data));
            }

            return $createdDevices;
        });
    }

    public function approveDevice(int $deviceId): Device
    {
        /** @var Device|null $device */
        $device = $this->findById($deviceId);

        if (! $device) {
            throw ValidationException::withMessages([
                'device' => [__('device.not_found')],
            ]);
        }

        if ($device->isApproved()) {
            throw ValidationException::withMessages([
                'status' => [__('device.already_approved')],
            ]);
        }

        if (! $device->isPending()) {
            throw ValidationException::withMessages([
                'status' => [__('device.approval_only_pending')],
            ]);
        }

        return $this->repository->approveDevice($deviceId);
    }

    public function rejectDevice(int $deviceId): Device
    {
        /** @var Device|null $device */
        $device = $this->findById($deviceId);

        if (! $device) {
            throw ValidationException::withMessages([
                'device' => [__('device.not_found')],
            ]);
        }

        if ($device->isRejected()) {
            throw ValidationException::withMessages([
                'status' => [__('device.already_rejected')],
            ]);
        }

        if (! $device->isPending()) {
            throw ValidationException::withMessages([
                'status' => [__('device.rejection_only_pending')],
            ]);
        }

        return $this->repository->rejectDevice($deviceId);
    }

    public function getDeviceWithAccounts(int $deviceId): ?Device
    {
        return $this->repository->getDeviceWithAccounts($deviceId);
    }
}
