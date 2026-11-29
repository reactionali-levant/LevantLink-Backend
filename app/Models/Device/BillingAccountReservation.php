<?php

namespace App\Models\Device;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingAccountReservation extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_COMMITTED = 'committed';

    public const STATUS_RELEASED = 'released';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'public_id',
        'billing_account',
        'billing_day',
        'previous_billing_account',
        'device_account_id',
        'user_id',
        'status',
        'active_slot',
        'expires_at',
        'committed_at',
    ];

    protected function casts(): array
    {
        return [
            'billing_day' => 'integer',
            'expires_at' => 'datetime',
            'committed_at' => 'datetime',
        ];
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeHolding(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where('active_slot', 1)
            ->where('expires_at', '>', now());
    }

    public function hasLapsed(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }
}
