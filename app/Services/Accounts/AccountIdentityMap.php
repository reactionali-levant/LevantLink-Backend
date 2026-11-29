<?php

declare(strict_types=1);

namespace App\Services\Accounts;

use App\Models\Device\DeviceAccount;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves DeviceAccount rows by ACC / serial for capture, sync, and operations.
 *
 * Phase 3 thin map — see docs/ACCOUNT_MAPPING.md.
 */
final class AccountIdentityMap
{
    public function findByAccNumber(string $accNumber): ?DeviceAccount
    {
        $acc = trim($accNumber);
        if ($acc === '') {
            return null;
        }

        return DeviceAccount::query()
            ->with(['customerDevice', 'customer'])
            ->where('acc_number', $acc)
            ->orderBy('id')
            ->first();
    }

    public function findBySerialNumber(string $serial): ?DeviceAccount
    {
        $serial = trim($serial);
        if ($serial === '') {
            return null;
        }

        return DeviceAccount::query()
            ->with(['customerDevice', 'customer'])
            ->whereHas('customerDevice', static function (Builder $q) use ($serial): void {
                $q->where('serial_number', $serial);
            })
            ->orderBy('id')
            ->first();
    }

    /**
     * Safe fields for operations / panel responses (no ameen / financial_status).
     *
     * @return array<string, mixed>|null
     */
    public function presentSafe(?DeviceAccount $account): ?array
    {
        if ($account === null) {
            return null;
        }

        return [
            'id' => (int) $account->id,
            'acc_number' => $account->acc_number,
            'account_number' => $account->account_number,
            'billing_account' => $account->billing_account,
            'payment_due_date' => $account->payment_due_date?->format('Y-m-d'),
            'payment_date' => $account->payment_date,
            'status' => $account->status instanceof \BackedEnum
                ? $account->status->value
                : $account->status,
            'serial_number' => $account->customerDevice?->serial_number,
        ];
    }

    /**
     * Billing fields used by invoice / due-amount readers.
     *
     * @return array{
     *     id:int,
     *     acc_number:?string,
     *     billing_account:?string,
     *     financial_value_amount:mixed,
     *     financial_status:?string,
     *     payment_due_date:?string,
     *     payment_date:mixed
     * }|null
     */
    public function billingFields(?DeviceAccount $account): ?array
    {
        if ($account === null) {
            return null;
        }

        return [
            'id' => (int) $account->id,
            'acc_number' => $account->acc_number,
            'billing_account' => $account->billing_account,
            'financial_value_amount' => $account->financial_value_amount,
            'financial_status' => $account->financial_status,
            'payment_due_date' => $account->payment_due_date?->format('Y-m-d'),
            'payment_date' => $account->payment_date,
        ];
    }
}
