<?php

declare(strict_types=1);

namespace App\Models\Operations;

use App\Models\Device\DeviceAccount;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class OperationEvent extends Model
{
    protected $table = 'operation_events';

    protected $fillable = [
        'event_uuid',
        'device_account_id',
        'user_id',
        'operation',
        'source',
        'acc_number',
        'serial_number',
        'payload',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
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
}
