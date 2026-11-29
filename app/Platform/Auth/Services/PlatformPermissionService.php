<?php

declare(strict_types=1);

namespace App\Platform\Auth\Services;

use App\Models\User\User;

/**
 * Thin bridge from st-helper permission constants to Spatie `can()`.
 *
 * Full PlatformPermission catalogue is not ported; authorizer call sites keep
 * the same constant names and resolve through the existing role/permission
 * tables.
 */
final class PlatformPermissionService
{
    public const ACCOUNTS_SENSITIVE_VIEW = 'starlink-accounts.sensitive-fields.view';

    public const PROVIDER_BILLING_CAPTURE = 'provider-billing.capture';

    public const PROVIDER_BILLING_VIEW = 'provider-billing.view';

    public const PROVIDER_BILLING_CORRECT = 'provider-billing.correct';

    public const PROVIDER_BILLING_CORRECT_FULL = 'provider-billing.correct-full';

    public const PROVIDER_BILLING_INVOICE_SETTINGS = 'provider-billing.invoice-settings';

    public const PROVIDER_BILLING_EVIDENCE_MANAGE = 'provider-billing.evidence.manage';

    public const PROVIDER_BILLING_DELETE = 'provider-billing.delete';

    public const PROVIDER_BILLING_SETTLE_DAY = 'provider-billing.settle-day';

    public const PROVIDER_BILLING_DIRECT_CAPTURE = 'provider-billing.direct-capture';

    public function allows(?User $user, string $permission): bool
    {
        if ($user === null) {
            return false;
        }

        if (method_exists($user, 'isDisabled') && $user->isDisabled()) {
            return false;
        }

        return $user->can($permission);
    }
}
