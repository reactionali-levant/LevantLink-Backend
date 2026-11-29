<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\ProviderBilling\ProviderBillingCapturer;
use App\Models\User\User;
use App\Support\Audit\AuditLogger;
use App\Support\BillingAccountKey;
use Illuminate\Console\Command;

/**
 * Assign (or revoke) a billing mailbox a person may capture provider billing for.
 *
 * Parses the mailbox through {@see BillingAccountKey} so day 28–31 clamp and
 * the bg.* grammar match DeviceAccountMailboxAllocator / BillingMailboxAssigner.
 * Capturer rows are authority, not occupancy — see docs/MAILBOX_OCCUPANCY.md.
 */
final class AssignProviderBillingCapturerCommand extends Command
{
    protected $signature = 'accounts:assign-provider-billing-capturer
                            {target : Exact numeric user ID or exact email}
                            {billing_account : A billing mailbox key or address, e.g. bg.6 or bg-6@example.com}
                            {--revoke : Deactivate the assignment instead of creating it}';

    protected $description = 'Assign (or revoke) a billing mailbox a person may record provider billing for.';

    public function handle(AuditLogger $audit): int
    {
        $targetValue = trim((string) $this->argument('target'));
        $target = ctype_digit($targetValue)
            ? User::query()->whereKey((int) $targetValue)->first()
            : User::query()->where('email', mb_strtolower($targetValue))->first();

        if ($target === null) {
            $this->error('Target must be an existing user selected by exact ID or email.');

            return self::FAILURE;
        }

        $key = BillingAccountKey::tryParseMailbox((string) $this->argument('billing_account'));
        if ($key === null) {
            $this->error('Billing account must parse as bg.<day> or bg.<day>.<NN> (an address is accepted).');

            return self::FAILURE;
        }

        $revoking = (bool) $this->option('revoke');

        $row = ProviderBillingCapturer::query()->firstOrNew([
            'user_id' => $target->id,
            'billing_account' => $key->value,
        ]);
        $row->is_active = ! $revoking;
        $row->save();

        $audit->success('accounts', $revoking
            ? 'provider_billing.capturer.revoked'
            : 'provider_billing.capturer.assigned', $target, [
                'target_user_id' => $target->id,
                'billing_account' => $key->value,
                'capacity' => BillingAccountKey::CAPACITY,
                'via' => 'console',
            ]);

        $this->info(sprintf(
            '%s %s for user #%d (%s). Capacity ceiling: %d.',
            $revoking ? 'Revoked' : 'Assigned',
            $key->value,
            $target->id,
            $target->email,
            BillingAccountKey::CAPACITY,
        ));

        return self::SUCCESS;
    }
}
