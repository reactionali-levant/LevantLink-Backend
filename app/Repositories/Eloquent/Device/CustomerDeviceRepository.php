<?php

namespace App\Repositories\Eloquent\Device;

use App\Enums\StaticOrderTypeEnum;
use App\Models\Device\CustomerDevice;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
class CustomerDeviceRepository extends BaseRepository implements CustomerDeviceInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(CustomerDevice $customerDevice)
    {
        $this->setModel($customerDevice);
    }

    public function assignToCustomer(array $data): CustomerDevice
    {
        return $this->create($data);
    }

    public function updateStatus(int $customerDeviceId, string $status): bool
    {
        return $this->update($customerDeviceId, [
            'status' => $status,
        ]);
    }

    public function getOldDevices(int $perPage = 15): LengthAwarePaginator
    {
        return CustomerDevice::query()
            ->whereHas('order', function ($query) {
                $query->where('order_type_id', StaticOrderTypeEnum::ADD_DEVICE->value);
            })
            ->with(['customer', 'deviceModel', 'device', 'order', 'account'])
            ->paginate($perPage);
    }
}
