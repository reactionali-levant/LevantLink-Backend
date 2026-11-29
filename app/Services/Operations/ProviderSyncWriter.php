<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\Device\DeviceAccount;
use App\Models\Operations\OperationEvent;
use App\Models\User\User;
use App\Services\Accounts\AccountIdentityMap;
use App\Services\Accounts\BillingReservationTarget;
use App\Support\Billing\AccountIdentifier;
use App\Support\BillingAccountKey;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Thin provider-sync writer for Phase 3.
 *
 * Allow-listed fields only. Never writes financial_status from the provider
 * (st-helper DECISIONS).
 */
final class ProviderSyncWriter
{
    public const SNAPSHOT_VERSION = 1;

    public function __construct(
        private readonly AccountIdentityMap $identity,
        private readonly BillingReservationTarget $targets,
    ) {}

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array{ok:bool,account:?array<string,mixed>,written:list<string>,event_id:string}
     */
    public function apply(User $actor, array $snapshot): array
    {
        try {
            return DB::transaction(fn (): array => $this->write($actor, $snapshot));
        } catch (UniqueConstraintViolationException $e) {
            $operationId = $snapshot['client_operation_id'] ?? null;
            if ($operationId && ($event = OperationEvent::where('event_uuid', $operationId)->first())) {
                return $this->replay($event, $actor, $snapshot);
            }

            throw new InvalidArgumentException('account_identifier_conflict', previous: $e);
        }
    }

    private function write(User $actor, array $snapshot): array
    {
        $operationId = $snapshot['client_operation_id'] ?? null;
        if ($operationId && ($prior = OperationEvent::where('event_uuid', $operationId)->first())) {
            return $this->replay($prior, $actor, $snapshot);
        }

        $references = array_filter(array_map(AccountIdentifier::normalize(...), [
            $snapshot['acc_number'] ?? null,
            $snapshot['account']['acc_number'] ?? null,
            $snapshot['service_line']['account_reference_id'] ?? null,
            $snapshot['account']['provider_account_reference'] ?? null,
            $snapshot['billing']['account_reference'] ?? null,
        ]), static fn (?string $reference): bool => $reference !== null);
        if (count(array_unique(array_map('strtolower', $references))) > 1) {
            throw new InvalidArgumentException('account_identifier_conflict');
        }

        $acc = array_values($references)[0] ?? null;
        $serial = trim((string) ($snapshot['serial_number'] ?? $snapshot['dish_serial_number']
            ?? $snapshot['service_line']['terminal']['dish_serial_number'] ?? ''));
        $byAcc = $acc !== null ? $this->identity->findByAccNumber($acc) : null;
        $bySerial = $serial !== '' ? $this->identity->findBySerialNumber($serial) : null;
        if ($byAcc !== null && $bySerial !== null && ! $byAcc->is($bySerial)) {
            throw new InvalidArgumentException('account_identifier_conflict');
        }

        $account = $bySerial ?? $byAcc;
        if (! empty($snapshot['alias_evidence'])) {
            $target = $this->targets->resolve([
                ...($snapshot['service_line']['terminal'] ?? []),
                'alias_evidence' => $snapshot['alias_evidence'],
            ]);
            if (is_string($target)) {
                throw new InvalidArgumentException($target);
            }
            if ($account !== null && ! $target->is($account)) {
                throw new InvalidArgumentException('account_identifier_conflict');
            }
            // Establishing a new ACC binding also requires a physical match.
            if ($account === null && $acc !== null && blank($target->acc_number)) {
                throw new InvalidArgumentException('account_not_matched');
            }
            $account = $target;
        }
        if ($account === null) {
            throw new InvalidArgumentException('account_not_matched');
        }
        $account = DeviceAccount::query()->lockForUpdate()->find($account->id);
        if ($account === null) {
            throw new InvalidArgumentException('account_not_matched');
        }

        $writes = [];
        $billingAccount = $snapshot['billing_account'] ?? $snapshot['account']['billing_account'] ?? null;
        if (is_string($billingAccount) && trim($billingAccount) !== '') {
            $key = BillingAccountKey::tryParse(trim($billingAccount));
            if ($key !== null) {
                $writes['billing_account'] = $key->value;
            }
        }

        $due = $snapshot['payment_due_date'] ?? $snapshot['billing']['payment_due_date'] ?? $snapshot['billing']['next_due_date'] ?? null;
        if (is_string($due) && preg_match('/^\d{4}-\d{2}-\d{2}/', $due) === 1) {
            $writes['payment_due_date'] = substr($due, 0, 10);
        }

        $day = $snapshot['payment_date'] ?? $snapshot['billing']['billing_day_of_month'] ?? null;
        if (is_numeric($day)) {
            $normalized = BillingAccountKey::normalizeDay((int) $day);
            // Store provider day as reported when 1–31; clamp only for mailbox family.
            $raw = (int) $day;
            if ($raw >= 1 && $raw <= 31) {
                $writes['payment_date'] = $raw;
            } elseif ($normalized !== null) {
                $writes['payment_date'] = $normalized;
            }
        }

        $storedAcc = AccountIdentifier::normalize($account->acc_number);
        if ($acc !== null && $storedAcc !== null && strcasecmp($acc, $storedAcc) !== 0) {
            throw new InvalidArgumentException('account_identifier_conflict');
        }
        if ($storedAcc === null && $acc !== null) {
            $writes['acc_number'] = $acc;
        }

        // Explicitly never copy financial_status from provider snapshot.
        unset($writes['financial_status']);

        $account->fill($writes);
        $written = array_keys($account->getDirty());
        if ($written !== []) {
            $account->save();
        }

        $eventId = $operationId ?? (string) Str::uuid();
        $result = [
            'ok' => true,
            'mode' => 'live',
            'account' => $this->identity->presentSafe($account),
            'written' => $written,
            'outcome' => $written === [] ? 'exact_match' : 'safe_provider_update',
            'changes' => array_map(static fn (string $field): array => ['field' => $field], $written),
            'event_id' => $eventId,
        ];

        OperationEvent::query()->create([
            'event_uuid' => $eventId,
            'device_account_id' => $account->id,
            'user_id' => $actor->id,
            'operation' => 'provider_sync',
            'source' => 'extension',
            'acc_number' => $acc ?? $account->acc_number,
            'serial_number' => $serial !== '' ? $serial : $account->customerDevice?->serial_number,
            'payload' => [
                'written' => $written,
                'snapshot_keys' => array_keys($snapshot),
                'snapshot_hash' => $operationId ? $this->fingerprint($snapshot) : null,
                'response' => $operationId ? $result : null,
            ],
            'occurred_at' => now(),
        ]);

        return $result;
    }

    private function replay(OperationEvent $event, User $actor, array $snapshot): array
    {
        if ((int) $event->user_id !== (int) $actor->id
            || $event->operation !== 'provider_sync'
            || ($event->payload['snapshot_hash'] ?? null) !== $this->fingerprint($snapshot)
            || ! is_array($event->payload['response'] ?? null)) {
            throw new InvalidArgumentException('provider_sync_operation_reused');
        }

        return $event->payload['response'];
    }

    private function fingerprint(array $snapshot): string
    {
        return hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }
}
