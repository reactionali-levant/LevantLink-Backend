<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\Device\DeviceAccount;
use App\Support\Billing\AccountIdentifier;
use Illuminate\Database\Eloquent\Builder;

final readonly class BillingReservationTarget
{
    public function __construct(private CompanyAliasResolver $aliases) {}

    /** @param array<string, mixed> $evidence */
    public function resolve(array $evidence): DeviceAccount|string
    {
        $account = null;
        if (is_array($evidence['alias_evidence'] ?? null)) {
            $alias = $this->aliases->resolve(array_column($evidence['alias_evidence'], 'email'));
            if (! $alias->isResolved()) {
                return $alias->status === CompanyAliasResolution::AMBIGUOUS ? 'alias_ambiguous' : 'alias_missing';
            }
            $accounts = DeviceAccount::query()->where('account_number', $alias->accountNumber())->limit(2)->get();
            if ($accounts->count() !== 1) {
                return $accounts->isEmpty() ? 'account_not_matched' : 'alias_ambiguous';
            }
            $account = $accounts->first();
        }

        $matches = [];
        foreach (['dish_serial_number' => 'serial_number', 'kit_number' => 'kit_number', 'user_terminal_id' => 'ut_number'] as $key => $column) {
            $raw = $evidence[$key] ?? null;
            $value = AccountIdentifier::normalize($raw);
            if ($value === null || $value === '') {
                continue;
            }
            $rows = DeviceAccount::query()->whereHas('customerDevice', static function (Builder $query) use ($column, $value, $raw): void {
                $query->whereIn($column, array_unique([$value, trim($raw)]));
            })->limit(2)->get();
            if ($rows->count() > 1) {
                return $account === null ? 'identity_conflict' : 'device_registered_elsewhere';
            }
            if ($rows->isNotEmpty()) {
                $match = $rows->first();
                $matches[$match->getKey()] = $match;
            }
        }

        if ($account !== null) {
            return $matches === [] || (count($matches) === 1 && isset($matches[$account->getKey()]))
                ? $account
                : 'device_registered_elsewhere';
        }

        return match (count($matches)) {
            0 => 'account_not_matched',
            1 => reset($matches),
            default => 'identity_conflict',
        };
    }
}
