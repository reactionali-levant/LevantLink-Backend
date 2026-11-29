<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\Operations\OperationEvent;
use App\Models\User\User;
use App\Services\Accounts\AccountIdentityMap;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class OperationEventRecorder
{
    public function __construct(
        private readonly AccountIdentityMap $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{event_id:string,recorded:bool}
     */
    public function append(User $actor, array $input): array
    {
        $eventUuid = trim((string) ($input['event_id'] ?? $input['event_uuid'] ?? ''));
        if ($eventUuid === '') {
            $eventUuid = (string) Str::uuid();
        }

        $acc = trim((string) ($input['acc_number'] ?? ''));
        $serial = trim((string) ($input['serial_number'] ?? ''));
        $account = null;
        if ($acc !== '') {
            $account = $this->identity->findByAccNumber($acc);
        }
        if ($account === null && $serial !== '') {
            $account = $this->identity->findBySerialNumber($serial);
        }

        $event = OperationEvent::query()->firstOrCreate(['event_uuid' => $eventUuid], [
            'device_account_id' => $account?->id,
            'user_id' => $actor->id,
            'operation' => (string) ($input['operation'] ?? 'ops.event'),
            'source' => (string) ($input['source'] ?? 'extension'),
            'acc_number' => $acc !== '' ? $acc : null,
            'serial_number' => $serial !== '' ? $serial : null,
            'payload' => is_array($input['payload'] ?? null) ? $input['payload'] : $input,
            'occurred_at' => now(),
        ]);
        if ((int) $event->user_id !== (int) $actor->id || $event->operation !== ($input['operation'] ?? 'ops.event')) {
            throw new InvalidArgumentException('operation_event_reused');
        }

        return ['event_id' => $event->event_uuid, 'recorded' => $event->wasRecentlyCreated];
    }
}
