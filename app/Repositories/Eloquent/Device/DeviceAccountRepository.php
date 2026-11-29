<?php

namespace App\Repositories\Eloquent\Device;

use App\Enums\DeviceAccountsStatusEnum;
use App\Models\Device\DeviceAccount;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Device\DeviceAccountInterface;
use Illuminate\Support\LazyCollection;

class DeviceAccountRepository extends BaseRepository implements DeviceAccountInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct(DeviceAccount $device)
    {
        $this->setModel($device);
    }

    public function assignToCustomer(array $data): DeviceAccount
    {
        $payload = array_merge($data, [
            'status'    => DeviceAccountsStatusEnum::ACTIVE->value,
            'join_date' => now()->toDateString(),
        ]);

        return $this->create($payload);
    }

    public function updateStatus(int $deviceAccountId, DeviceAccountsStatusEnum|string $status): bool
    {
        $statusValue = $status instanceof DeviceAccountsStatusEnum ? $status->value : $status;

        return $this->update($deviceAccountId, [
            'status' => $statusValue,
        ]);
    }

    public function findForUpdate(string|int $modelId): ?DeviceAccount
    {
        return $this->model->newQuery()
            ->lockForUpdate()
            ->find($modelId);
    }
    public function markExpiredByExpiryDate(string $today): int
    {
        return $this->model->newQuery()
            ->where('status', DeviceAccountsStatusEnum::ACTIVE->value)
            ->whereDate('expiry', '<=', $today)
            ->update(['status' => DeviceAccountsStatusEnum::EXPIRED->value]);
    }

    public function getExpiredOrSuspendedAccounts(): LazyCollection
    {
        return $this->model->newQuery()
            ->whereIn('status', [
                DeviceAccountsStatusEnum::EXPIRED->value,
                DeviceAccountsStatusEnum::SUSPENDED->value,
            ])
            ->lazy();
    }
}
