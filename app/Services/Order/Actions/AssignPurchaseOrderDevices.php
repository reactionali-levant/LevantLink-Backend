<?php

namespace App\Services\Order\Actions;

use App\Enums\CustomerDeviceStatusEnum;
use App\Enums\DeviceStatusEnum;
use App\Models\Device\Device;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\CustomerDeviceInterface;
use App\Repositories\Interfaces\Device\DeviceInterface;
use App\Services\Order\OrderLookup;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class AssignPurchaseOrderDevices
{
    public function __construct(
        private readonly CustomerDeviceInterface $customerDeviceRepository,
        private readonly DeviceInterface $deviceRepository,
        private readonly OrderLookup $orderLookup,
    ) {}

    public function assign(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = $this->orderLookup->findOrderOrFail($data['order_id']);
            $device = $this->findDeviceOrFail($data['device_id']);

            if (is_null($device->warehouse_id)) {
                throw new Exception(__('order.external_sale_device_cannot_be_ordered'));
            }

            if ($device->warehouse_id !== $order->warehouse_id) {
                throw new Exception(__('order.device_not_in_order_warehouse'));
            }

            if (! $device->isAvailable()) {
                throw new Exception(__('order.device_is_not_available'));
            }

            $this->validateDeviceCapacityAndEligibility($order, [$device]);

            $this->associateCustomerDevice($order, $device);

            return $order->fresh([
                'customer',
                'customerDevices.device',
                'orderPurchases',
                'status',
            ]);
        });
    }

    public function assignBulk(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $order = $this->orderLookup->findOrderOrFail($data['order_id']);
            $deviceIds = $data['device_ids'];
            $newDevicesCount = count($deviceIds);

            $devices = Device::whereIn('id', $deviceIds)->get();
            if ($devices->count() !== $newDevicesCount) {
                throw new Exception(__('order.some_devices_not_found'));
            }

            foreach ($devices as $device) {
                if ($device->warehouse_id !== $order->warehouse_id) {
                    throw new Exception(__('order.device_not_in_order_warehouse'));
                }
            }

            $this->validateDeviceCapacityAndEligibility($order, $devices);

            foreach ($devices as $device) {
                $this->associateCustomerDevice($order, $device);
            }

            return $order->fresh([
                'customer',
                'orderType',
                'status',
                'invoice.type',
                'invoice.status',
                'account',
                'customerDevices.device',
                'orderPurchases',
                'orderUpdates',
            ]);
        });
    }

    private function findDeviceOrFail(int $deviceId): Device
    {
        $device = $this->deviceRepository->findById($deviceId);
        if (! $device) {
            throw new Exception(__('order.device_not_found'));
        }

        return $device;
    }

    private function validateDeviceCapacityAndEligibility(Order $order, array|Collection $newDevices): void
    {
        $order->loadMissing('orderPurchases.deviceModel.deviceType');

        $expectedQuantity = (int) $order->orderPurchases->sum('quantity');
        $existingDeviceIds = $order->customerDevices()->pluck('device_id')->toArray();
        $actualDevicesCount = count($existingDeviceIds);

        if (($actualDevicesCount + count($newDevices)) > $expectedQuantity) {
            throw new Exception(__('order.devices_count_exceeded'));
        }

        $requiredDeviceTypeIds = $order->orderPurchases
            ->pluck('deviceModel.device_type_id')
            ->filter()
            ->unique();

        foreach ($newDevices as $device) {
            if (in_array($device->id, $existingDeviceIds, true)) {
                throw new Exception(__('order.device_already_added_to_order'));
            }

            $deviceTypeId = $device->deviceModel?->device_type_id;
            if (! $requiredDeviceTypeIds->contains($deviceTypeId)) {
                throw new Exception(__('order.device_type_mismatch'));
            }
        }
    }

    private function associateCustomerDevice(Order $order, Device $device): void
    {
        $this->customerDeviceRepository->create([
            'customer_id'     => $order->customer_id,
            'device_id'       => $device->id,
            'device_model_id' => $device->device_model_id,
            'serial_number'   => $device->serial_number,
            'order_id'        => $order->id,
            'status'          => CustomerDeviceStatusEnum::PENDING,
        ]);

        $this->deviceRepository->update($device->id, [
            'status' => DeviceStatusEnum::RESERVED->value,
        ]);
    }
}
