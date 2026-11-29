<?php

namespace App\Models\Order;

use App\Enums\OrderUpdateTypeEnum;
use App\Models\Service\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderUpdate extends Model
{
    protected $fillable = [
        'order_id',
        'old_service_id',
        'new_service_id',
        'days_difference',
        'type',
    ];

    protected $casts = [
        'type' => OrderUpdateTypeEnum::class,
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function oldService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'old_service_id')->withTrashed();
    }

    public function newService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'new_service_id')->withTrashed();
    }
}
