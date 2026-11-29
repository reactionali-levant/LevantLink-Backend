<?php

namespace App\Models\Device;

use App\Enums\CustomerDeviceStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\Device;
use App\Models\Device\DeviceModel;
use App\Models\Order\Order;
use App\Models\Ticket\Ticket;
use App\Models\User\Customer;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CustomerDevice extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $hidden = ['active_serial_number'];

    protected $fillable = [
        'customer_id',
        'device_id',
        'device_model_id',
        'serial_number',
        'order_id',
        'status',
    ];

    protected $casts = [
        'status' => CustomerDeviceStatusEnum::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }
    public function account(): HasOne
    {
        return $this->hasOne(DeviceAccount::class, 'customer_device_id');
    }
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class, 'device_model_id')->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['customer_id'] ?? null, function (Builder $q, $customerId) {
            $q->where('customer_id', $customerId);
        });

        $query->when($filters['device_id'] ?? null, function (Builder $q, $deviceId) {
            $q->where('device_id', $deviceId);
        });

        $query->when($filters['device_model_id'] ?? null, function (Builder $q, $deviceModelId) {
            $q->where('device_model_id', $deviceModelId);
        });

        $query->when($filters['serial_number'] ?? null, function (Builder $q, $serial) {
            $q->where('serial_number', 'like', '%' . $serial . '%');
        });

        $query->when(filter_var($filters['without_device'] ?? false, FILTER_VALIDATE_BOOLEAN), function (Builder $q) {
            $q->whereNull('device_id');
        });

        $query->when($filters['created_from'] ?? null, function (Builder $q, $from) {
            $q->whereDate('created_at', '>=', $from);
        });

        $query->when($filters['created_to'] ?? null, function (Builder $q, $to) {
            $q->whereDate('created_at', '<=', $to);
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];
            $statusValues = array_map(fn($s) => $s instanceof CustomerDeviceStatusEnum ? $s->value : $s, $statuses);
            $q->whereIn('status', $statusValues);
        });

        $query->when(! empty($filters['with_customer']), function (Builder $q) {
            $q->with('customer');
        });

        $query->when(! empty($filters['with_device']), function (Builder $q) {
            $q->with('device');
        });

        $query->when(! empty($filters['with_device_model']), function (Builder $q) {
            $q->with('deviceModel');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::select(
                'status',
                __('customer_device.filters.status'),
                FilterDefinition::fromEnum(CustomerDeviceStatusEnum::class)
            ),
        ];
    }
}
