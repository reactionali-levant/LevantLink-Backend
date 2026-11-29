<?php

namespace App\Models\Device;

use App\Models\Service\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeviceAccountService extends Model
{
    protected $fillable = [
        'subscription_id',
        'device_account_id',
        'is_base_service'
    ];

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'subscription_id');
    }


    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class, 'device_account_id');
    }
}
