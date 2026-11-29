<?php

namespace App\Repositories\Interfaces\Device;

use App\Models\Device\DeviceAccount;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Support\LazyCollection;

interface DeviceAccountInterface extends BaseInterface
{
    public function assignToCustomer(array $data): DeviceAccount;
    public function updateStatus(int $deviceAccountId, string $status): bool;
    public function findForUpdate(string|int $modelId): ?DeviceAccount;
    public function markExpiredByExpiryDate(string $today): int;
    public function getExpiredOrSuspendedAccounts(): LazyCollection;
}