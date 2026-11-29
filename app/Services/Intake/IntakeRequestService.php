<?php

declare(strict_types=1);

namespace App\Services\Intake;

use App\Models\Intake\IntakeRequest;
use App\Models\User\User;
use App\Services\Accounts\AccountIdentityMap;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Minimal intake request status machine:
 * submitted → claimed → completed | handed_off
 */
final class IntakeRequestService
{
    public function __construct(
        private readonly AccountIdentityMap $identity,
        private readonly ReactivationPaymentRule $reactivationRule,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(User $actor, array $input): array
    {
        $type = trim((string) ($input['type'] ?? 'general'));
        $acc = trim((string) ($input['acc_number'] ?? ''));
        $account = $acc !== '' ? $this->identity->findByAccNumber($acc) : null;

        $row = IntakeRequest::query()->create([
            'public_id' => (string) Str::ulid(),
            'type' => $type !== '' ? $type : 'general',
            'status' => IntakeRequest::STATUS_SUBMITTED,
            'device_account_id' => $account?->id,
            'acc_number' => $acc !== '' ? $acc : null,
            'created_by_user_id' => $actor->id,
            'payload' => $input,
        ]);

        return $this->present($row);
    }

    /** @return list<array<string, mixed>> */
    public function list(?string $status = null, int $limit = 50): array
    {
        $query = IntakeRequest::query()->orderByDesc('id')->limit(max(1, min($limit, 100)));
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        return $query->get()->map(fn (IntakeRequest $row) => $this->present($row))->all();
    }

    public function find(int|string $id): ?IntakeRequest
    {
        if (is_numeric($id)) {
            return IntakeRequest::query()->find((int) $id);
        }

        return IntakeRequest::query()->where('public_id', (string) $id)->first();
    }

    /** @return array<string, mixed> */
    public function claim(User $actor, IntakeRequest $request): array
    {
        if ($request->status !== IntakeRequest::STATUS_SUBMITTED) {
            if ($request->status === IntakeRequest::STATUS_CLAIMED
                && (int) $request->claimed_by_user_id === (int) $actor->id) {
                return $this->present($request);
            }
            throw new InvalidArgumentException('state_conflict');
        }

        $request->forceFill([
            'status' => IntakeRequest::STATUS_CLAIMED,
            'claimed_by_user_id' => $actor->id,
            'claimed_at' => now(),
        ])->save();

        return $this->present($request->fresh());
    }

    /** @return array<string, mixed> */
    public function handoff(User $actor, IntakeRequest $request, ?string $reason = null): array
    {
        $this->assertClaimedBy($actor, $request);

        $request->forceFill([
            'status' => IntakeRequest::STATUS_HANDED_OFF,
            'handoff_reason' => $reason ?: 'payment_due',
            'handed_off_at' => now(),
        ])->save();

        return $this->present($request->fresh());
    }

    /** @return array<string, mixed> */
    public function withdrawHandoff(User $actor, IntakeRequest $request): array
    {
        if ($request->status !== IntakeRequest::STATUS_HANDED_OFF) {
            throw new InvalidArgumentException('state_conflict');
        }
        if ((int) $request->claimed_by_user_id !== (int) $actor->id) {
            throw new InvalidArgumentException('forbidden');
        }

        $request->forceFill([
            'status' => IntakeRequest::STATUS_CLAIMED,
            'handoff_reason' => null,
            'handed_off_at' => null,
        ])->save();

        return $this->present($request->fresh());
    }

    /** @return array<string, mixed> */
    public function convert(User $actor, IntakeRequest $request, string $target): array
    {
        $this->assertClaimedBy($actor, $request);
        $target = trim($target);
        if ($target === '') {
            throw new InvalidArgumentException('validation_error');
        }

        $request->forceFill([
            'convert_target' => $target,
            'type' => $target,
        ])->save();

        return $this->present($request->fresh());
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function complete(User $actor, IntakeRequest $request, array $input = []): array
    {
        if (! in_array($request->status, [
            IntakeRequest::STATUS_CLAIMED,
            IntakeRequest::STATUS_HANDED_OFF,
        ], true)) {
            throw new InvalidArgumentException('state_conflict');
        }
        if ((int) $request->claimed_by_user_id !== (int) $actor->id) {
            throw new InvalidArgumentException('forbidden');
        }

        $completion = is_array($input) ? $input : [];
        if ($this->isReactivation($request)) {
            $account = $request->device_account_id
                ? $request->deviceAccount
                : ($request->acc_number ? $this->identity->findByAccNumber((string) $request->acc_number) : null);

            $completion['reactivation_payment'] = $this->reactivationRule->decideDueDate(
                now(),
                (string) ($input['time_source'] ?? 'trusted'),
                $account?->payment_due_date ?? $input['payment_due_date'] ?? null,
            );
        }

        $request->forceFill([
            'status' => IntakeRequest::STATUS_COMPLETED,
            'completion' => $completion,
            'completed_at' => now(),
        ])->save();

        return $this->present($request->fresh());
    }

    /** @return array<string, mixed> */
    public function present(IntakeRequest $request): array
    {
        return [
            'id' => (int) $request->id,
            'public_id' => $request->public_id,
            'type' => $request->type,
            'status' => $request->status,
            'acc_number' => $request->acc_number,
            'device_account_id' => $request->device_account_id,
            'claimed_by_user_id' => $request->claimed_by_user_id,
            'convert_target' => $request->convert_target,
            'handoff_reason' => $request->handoff_reason,
            'completion' => $request->completion,
            'claimed_at' => $request->claimed_at?->toIso8601String(),
            'handed_off_at' => $request->handed_off_at?->toIso8601String(),
            'completed_at' => $request->completed_at?->toIso8601String(),
            'created_at' => $request->created_at?->toIso8601String(),
        ];
    }

    private function assertClaimedBy(User $actor, IntakeRequest $request): void
    {
        if ($request->status !== IntakeRequest::STATUS_CLAIMED) {
            throw new InvalidArgumentException('state_conflict');
        }
        if ((int) $request->claimed_by_user_id !== (int) $actor->id) {
            throw new InvalidArgumentException('forbidden');
        }
    }

    private function isReactivation(IntakeRequest $request): bool
    {
        $type = strtolower((string) $request->type);

        return $type === IntakeRequest::TYPE_REACTIVATION
            || str_contains($type, 'reactivation');
    }
}
