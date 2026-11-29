<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Models\Operations\PlanChangeExecution;
use App\Models\User\User;
use App\Services\Accounts\AccountIdentityMap;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class PlanChangeExecutionService
{
    public function __construct(
        private readonly AccountIdentityMap $identity,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function claim(User $actor, array $input): array
    {
        $acc = trim((string) ($input['acc_number'] ?? ''));
        $serial = trim((string) ($input['serial_number'] ?? $input['dish_serial_number'] ?? ''));
        $account = $acc !== '' ? $this->identity->findByAccNumber($acc) : null;
        if ($account === null && $serial !== '') {
            $account = $this->identity->findBySerialNumber($serial);
        }

        $execution = PlanChangeExecution::query()->create([
            'public_id' => (string) Str::ulid(),
            'device_account_id' => $account?->id,
            'claimed_by_user_id' => $actor->id,
            'request_reference' => isset($input['request_reference']) ? (string) $input['request_reference'] : null,
            'state' => PlanChangeExecution::STATE_CLAIMED,
            'current_package' => isset($input['current_package']) ? (string) $input['current_package'] : null,
            'target_package' => isset($input['target_package']) ? (string) $input['target_package'] : null,
            'current_product_id' => isset($input['current_product_id']) ? (string) $input['current_product_id'] : null,
            'target_product_id' => isset($input['target_product_id']) ? (string) $input['target_product_id'] : null,
            'details' => [
                'eligibility' => $input['eligibility'] ?? null,
            ],
            'claimed_at' => now(),
        ]);

        return $this->present($execution);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function report(User $actor, PlanChangeExecution $execution, array $input): array
    {
        if ((int) $execution->claimed_by_user_id !== (int) $actor->id) {
            throw new InvalidArgumentException('execution_not_claimable');
        }

        if ($execution->state !== PlanChangeExecution::STATE_CLAIMED
            && $execution->state !== PlanChangeExecution::STATE_REPORTED) {
            throw new InvalidArgumentException('state_conflict');
        }

        $details = is_array($input['details'] ?? null) ? $input['details'] : [];
        $outcome = (string) ($input['outcome'] ?? 'unknown');

        $execution->forceFill([
            'state' => $outcome === 'verified'
                ? PlanChangeExecution::STATE_VERIFIED
                : PlanChangeExecution::STATE_REPORTED,
            'outcome' => $outcome,
            'http_status' => isset($details['http_status']) ? (int) $details['http_status'] : null,
            'provider_error_codes' => array_values(array_map(
                'strval',
                (array) ($details['provider_error_codes'] ?? []),
            )),
            'details' => array_merge((array) $execution->details, $details),
            'reported_at' => now(),
        ])->save();

        return $this->present($execution->fresh());
    }

    /** @return array<string, mixed> */
    public function present(PlanChangeExecution $execution): array
    {
        return [
            'id' => $execution->public_id,
            'state' => $execution->state,
            'request_reference' => $execution->request_reference,
            'current_package' => $execution->current_package,
            'target_package' => $execution->target_package,
            'outcome' => $execution->outcome,
            'claimed_at' => $execution->claimed_at?->toIso8601String(),
            'reported_at' => $execution->reported_at?->toIso8601String(),
        ];
    }
}
