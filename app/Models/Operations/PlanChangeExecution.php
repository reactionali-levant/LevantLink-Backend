<?php

declare(strict_types=1);

namespace App\Models\Operations;

use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PlanChangeExecution extends Model
{
    public const STATE_CLAIMED = 'claimed';

    public const STATE_REPORTED = 'reported';

    public const STATE_VERIFIED = 'verified';

    public const STATE_REFUSED = 'refused';

    protected $table = 'plan_change_executions';

    protected $fillable = [
        'public_id',
        'device_account_id',
        'claimed_by_user_id',
        'request_reference',
        'state',
        'current_package',
        'target_package',
        'current_product_id',
        'target_product_id',
        'outcome',
        'http_status',
        'provider_error_codes',
        'details',
        'claimed_at',
        'reported_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_error_codes' => 'array',
            'details' => 'array',
            'claimed_at' => 'datetime',
            'reported_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class);
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by_user_id');
    }
}
