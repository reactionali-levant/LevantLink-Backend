<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProviderBillingEntry extends Model
{
    public const MATCHED = 'matched';

    public const UNMATCHED = 'unmatched';

    public const MISMATCH = 'billing_account_mismatch';

    /** @var list<string> */
    public const MATCH_STATES = [self::MATCHED, self::UNMATCHED, self::MISMATCH];

    public const OPERATION_BILLING_ACCOUNT = 'billing_account';

    public const OPERATION_NEW_ACTIVATION = 'new_activation';

    public const OPERATION_TRANSFER_OR_RENEWAL = 'transfer_or_renewal';

    /** @var list<string> */
    public const DIRECT_OPERATIONS = [
        self::OPERATION_NEW_ACTIVATION,
        self::OPERATION_TRANSFER_OR_RENEWAL,
    ];

    /** @var list<string> */
    public const OPERATIONS = [
        self::OPERATION_BILLING_ACCOUNT,
        self::OPERATION_NEW_ACTIVATION,
        self::OPERATION_TRANSFER_OR_RENEWAL,
    ];

    public const ATTRIBUTION_ATTRIBUTED = 'attributed';

    public const ATTRIBUTION_PENDING = 'pending';

    public const ATTRIBUTION_UNAVAILABLE = 'unavailable';

    public const ATTRIBUTION_CONFLICT = 'conflict';

    public const ATTRIBUTION_LEGACY = 'legacy';

    /** @var list<string> */
    public const ATTRIBUTION_STATES = [
        self::ATTRIBUTION_ATTRIBUTED,
        self::ATTRIBUTION_PENDING,
        self::ATTRIBUTION_UNAVAILABLE,
        self::ATTRIBUTION_CONFLICT,
        self::ATTRIBUTION_LEGACY,
    ];

    protected $table = 'provider_billing_entries';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'amount_usd' => 'decimal:2',
            'provider_amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_on' => 'date',
            'recorded_at' => 'datetime',
            'billing_due_date' => 'date',
            'billing_cycle_next_boundary_on' => 'date',
            'billing_day_of_month' => 'integer',
            'billing_period_anchor_failed_at' => 'datetime',
            'billing_period_previous_paid_at' => 'datetime',
            'provider_paid_at' => 'datetime',
            'superseded_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class, 'device_account_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id')->withTrashed();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(ProviderBillingEntryInvoice::class, 'provider_billing_entry_id')
            ->orderBy('invoice_due_at')
            ->orderBy('invoice_number');
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('superseded_at')->whereNull('deleted_at');
    }

    public function isCurrent(): bool
    {
        return $this->superseded_at === null && $this->deleted_at === null;
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }
}
