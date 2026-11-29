<?php

declare(strict_types=1);

namespace App\Models\Intake;

use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class IntakeRequest extends Model
{
    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_CLAIMED = 'claimed';

    public const STATUS_HANDED_OFF = 'handed_off';

    public const STATUS_COMPLETED = 'completed';

    public const TYPE_REACTIVATION = 'stopped_device_reactivation';

    protected $table = 'intake_requests';

    protected $fillable = [
        'public_id',
        'type',
        'status',
        'device_account_id',
        'acc_number',
        'claimed_by_user_id',
        'created_by_user_id',
        'convert_target',
        'handoff_reason',
        'payload',
        'completion',
        'claimed_at',
        'handed_off_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'completion' => 'array',
            'claimed_at' => 'datetime',
            'handed_off_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class);
    }

    public function claimedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'claimed_by_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }
}
