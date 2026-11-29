<?php

namespace App\Models\Device;

use App\Enums\DeviceStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Device\DeviceModel;
use App\Models\Invoice\InvoiceItem;
use App\Models\Order\OrderPurchase;
use App\Models\User\User;
use App\Models\Warehouse\Warehouse;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Auth;

class Device extends Model
{
    use HasAvailableFilters;

    protected $fillable = [
        "device_model_id",
        "created_by_id",
        "warehouse_id",
        "serial_number",
        "status",
        "price",
    ];

    protected $casts = [
        'price'  => 'decimal:2',
        'status' => DeviceStatusEnum::class,
    ];

    protected $attributes = [
        'status' => DeviceStatusEnum::AVAILABLE->value,
    ];

    public function isAvailable(): bool
    {
        return $this->status === DeviceStatusEnum::AVAILABLE;
    }

    public function isSold(): bool
    {
        return $this->status === DeviceStatusEnum::SOLD;
    }

    public function isDisposed(): bool
    {
        return $this->status === DeviceStatusEnum::DISPOSED;
    }

    public function isReserved(): bool
    {
        return $this->status === DeviceStatusEnum::RESERVED;
    }

    public function isApproved(): bool
    {
        return $this->status === DeviceStatusEnum::APPROVED;
    }

    public function isRejected(): bool
    {
        return $this->status === DeviceStatusEnum::REJECTED;
    }

    public function deviceModel(): BelongsTo
    {
        return $this->belongsTo(DeviceModel::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id')->withTrashed();
    }

    public function deviceAccounts(): HasManyThrough
    {
        return $this->hasManyThrough(
            DeviceAccount::class,
            CustomerDevice::class,
            'device_id',          // Foreign key on customer_devices table
            'customer_device_id', // Foreign key on device_accounts table
            'id',                 // Local key on devices table
            'id'                  // Local key on customer_devices table
        );
    }

    public function customerDevices(): HasMany
    {
        return $this->hasMany(CustomerDevice::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function orderPurchases(): HasMany
    {
        return $this->hasMany(OrderPurchase::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['serial_number'] ?? null, function (Builder $q, string $serial) {
            $q->where('serial_number', 'like', '%' . $serial . '%');
        });

        $query->when($filters['name'] ?? null, function (Builder $q, string $name) {
            $locale = app()->getLocale();

            $q->whereHas('deviceModel', function (Builder $sub) use ($name, $locale) {
                $sub->where("name->{$locale}", 'like', '%' . $name . '%')
                    ->orWhere('name->ar', 'like', '%' . $name . '%')
                    ->orWhere('name->en', 'like', '%' . $name . '%');
            });
        });

        $query->when($filters['device_model_id'] ?? null, function (Builder $q, $deviceModelId) {
            $q->where('device_model_id', $deviceModelId);
        });

        $query->when($filters['warehouse_id'] ?? null, function (Builder $q, $warehouseId) {
            $q->where('warehouse_id', $warehouseId);
        });

        $query->when($filters['created_by_id'] ?? null, function (Builder $q, $createdById) {
            $q->where('created_by_id', $createdById);
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];
            $statusValues = array_map(fn($s) => $s instanceof DeviceStatusEnum ? $s->value : $s, $statuses);
            $q->whereIn('status', $statusValues);
        });

        $query->when($filters['created_from'] ?? null, function (Builder $q, $from) {
            $q->whereDate('created_at', '>=', $from);
        });

        $query->when($filters['created_to'] ?? null, function (Builder $q, $to) {
            $q->whereDate('created_at', '<=', $to);
        });

        $query->when(! empty($filters['with_accounts']), function (Builder $q) {
            $q->with('deviceAccounts');
        });

        $query->when(! empty($filters['with_device_model']), function (Builder $q) {
            $q->with('deviceModel.deviceType');
        });

        $query->when(! empty($filters['with_warehouse']), function (Builder $q) {
            $q->with('warehouse');
        });

        $query->when(! empty($filters['with_created_by']), function (Builder $q) {
            $q->with('createdBy');
        });

        $query->when(! empty($filters['with_customer_devices']), function (Builder $q) {
            $q->with('customerDevices');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('serial_number', __('device.filters.serial_number')),
            FilterDefinition::text('name', __('device.filters.name')),
            FilterDefinition::select(
                'status',
                __('device.filters.status'),
                FilterDefinition::fromEnum(DeviceStatusEnum::class)
            ),
        ];
    }
    protected static function booted(): void
    {
        static::creating(function (Device $device) {
            if (Auth::check() && ! $device->created_by_id) {
                $device->created_by_id = Auth::id();
            }
        });
    }
}
