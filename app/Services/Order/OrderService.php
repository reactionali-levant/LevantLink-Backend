<?php

namespace App\Services\Order;

use App\Models\Order\Order;
use App\Repositories\Interfaces\Order\OrderInterface;
use App\Services\BaseService;
use App\Services\Order\Actions\ActivateCustomerDevice;
use App\Services\Order\Actions\AdvanceOrder;
use App\Services\Order\Actions\AssignPurchaseOrderDevices;
use App\Services\Order\Actions\CancelOrder;
use App\Services\Order\Actions\CreateAddDeviceOrder;
use App\Services\Order\Actions\CreateChangeSubscriptionOrder;
use App\Services\Order\Actions\CreateInstallationOrder;
use App\Services\Order\Actions\CreatePurchaseOrder;
use App\Services\Order\Actions\CreateReactivationOrder;
use App\Services\Order\Actions\CreateSuspendOrder;
use App\Services\Order\Actions\CreateTerminationOrder;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property OrderInterface $repository
 */
class OrderService extends BaseService
{
    public function __construct(
        OrderInterface $orderInterface,
        private readonly CreatePurchaseOrder $createPurchaseOrder,
        private readonly AssignPurchaseOrderDevices $assignPurchaseOrderDevices,
        private readonly CreateAddDeviceOrder $createAddDeviceOrder,
        private readonly ActivateCustomerDevice $activateCustomerDevice,
        private readonly AdvanceOrder $advanceOrder,
        private readonly CancelOrder $cancelOrder,
        private readonly CreateTerminationOrder $createTerminationOrder,
        private readonly CreateSuspendOrder $createSuspendOrder,
        private readonly CreateReactivationOrder $createReactivationOrder,
        private readonly CreateInstallationOrder $createInstallationOrder,
        private readonly CreateChangeSubscriptionOrder $createChangeSubscriptionOrder,
    ) {
        $this->setRepository($orderInterface);
    }

    public function getByCustomerId(int $customerId): Collection
    {
        return $this->repository->getByCustomerId($customerId);
    }

    public function getFiltered(array $filters = []): Collection
    {
        return $this->repository->getFiltered($filters);
    }

    public function createPurchaseOrder(array $data): Order
    {
        return $this->createPurchaseOrder->execute($data);
    }

    public function addCustomerDeviceByOrder(array $data): Order
    {
        return $this->assignPurchaseOrderDevices->assign($data);
    }

    public function addBulkCustomerDevicesByOrder(array $data): Order
    {
        return $this->assignPurchaseOrderDevices->assignBulk($data);
    }

    public function addDeviceOrder(array $data): Order
    {
        return $this->createAddDeviceOrder->execute($data);
    }

    public function activateCustomerDevice(array $data): Order
    {
        return $this->activateCustomerDevice->execute($data);
    }

    public function stepForward(int $orderId): Order
    {
        return $this->advanceOrder->execute($orderId);
    }

    public function cancelOrder(int $orderId, ?string $cancelNote = null): Order
    {
        return $this->cancelOrder->execute($orderId, $cancelNote);
    }

    public function createTerminationOrder(array $data): Order
    {
        return $this->createTerminationOrder->execute($data);
    }

    public function createSuspendOrder(array $data): Order
    {
        return $this->createSuspendOrder->execute($data);
    }

    public function createReactivationOrder(array $data): Order
    {
        return $this->createReactivationOrder->execute($data);
    }

    public function createInstallationOrder(array $data): Order
    {
        return $this->createInstallationOrder->execute($data);
    }

    public function createChangeSubscriptionOrder(array $data): Order
    {
        return $this->createChangeSubscriptionOrder->execute($data);
    }
}
