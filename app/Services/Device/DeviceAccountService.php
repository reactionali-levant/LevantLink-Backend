<?php

namespace App\Services\Device;

use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Order\Order;
use App\Repositories\Interfaces\Device\DeviceAccountInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/**
 * @property DeviceAccountInterface $repository
 */
class DeviceAccountService extends BaseService
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceAccountInterface $deviceAccountInterface)
    {
        $this->setRepository($deviceAccountInterface);
    }

    public function assignToCustomer(array $data): DeviceAccount
    {
        return $this->repository->assignToCustomer($data);
    }

    public function updateStatus(Model $deviceAccount, string $status): bool
    {
        return $this->repository->updateStatus($deviceAccount->id, $status);
    }

    public function getDeviceAccountOrders(int $accountId): LengthAwarePaginator
    {
        return Order::where('account_id', $accountId)
            ->with([
                'status',
                'invoice.items.service',
                'customer'
            ])
            ->latest()
            ->paginate(15);
    }

    public function getDeviceAccountInvoices(int $accountId): LengthAwarePaginator
    {
        return Invoice::where('device_account_id', $accountId)
            ->with([
                'status',
                'type',
                'items.service',
                'items.deviceModel'
            ])
            ->latest('id')
            ->paginate(15);
    }

    public function expireActiveAccounts(): int
    {
        return $this->repository->markExpiredByExpiryDate(now()->toDateString());
    }
}
