<?php

namespace App\Models\Invoice;

use App\Models\Device\DeviceModel;
use App\Models\Service\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'device_model_id',
        'service_id',
        'quantity',
        'price',
        'note',
    ];

    protected $attributes = [
        'price' => 0,
    ];

    protected $casts = [
        'price' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id', 'id')->withTrashed();
    }

    public function device(): BelongsTo
    {
        return $this->deviceModel();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function getTotalAttribute(): float
    {
        return (float) $this->price * $this->quantity;
    }
}