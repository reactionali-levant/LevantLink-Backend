<?php

namespace App\Models\Order;

use App\Models\Device\Device;
use App\Models\Device\DeviceModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPurchase extends Model
{
    protected $fillable = [
        'order_id',
        'device_model_id',
        'quantity'
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class)->withTrashed();
    }
}
