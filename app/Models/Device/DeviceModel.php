<?php

namespace App\Models\Device;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceType;
use App\Models\Order\OrderPurchase;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceModel extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        "name",
        "device_type_id",
        "price",
    ];

    protected $casts = [
        'name'  => 'array',
        'price' => 'decimal:2',
    ];

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function customerDevice(): HasMany
    {
        return $this->hasMany(CustomerDevice::class);
    }

    public function deviceType(): BelongsTo
    {
        return $this->belongsTo(DeviceType::class)->withTrashed();
    }

    public function orderPurchases(): HasMany
    {
        return $this->hasMany(OrderPurchase::class);
    }

    public function getNameAttribute(mixed $value): string
    {
        if (empty($value)) {
            return '';
        }

        $names = is_array($value) ? $value : json_decode($value, true);

        if (is_string($names)) {
            $names = json_decode($names, true);
        }

        if (is_array($names)) {
            $locale = app()->getLocale();

            return $names[$locale] ?? $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($value) ? $value : '';
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['name'] ?? null, function (Builder $q, string $name) {
            $locale = app()->getLocale();

            $q->where(function (Builder $sub) use ($name, $locale) {
                $sub->where("name->{$locale}", 'like', '%' . $name . '%')
                    ->orWhere('name->ar', 'like', '%' . $name . '%')
                    ->orWhere('name->en', 'like', '%' . $name . '%');
            });
        });

        $query->when(isset($filters['device_type_id']) && $filters['device_type_id'] !== '', function (Builder $q) use ($filters) {
            $typeIds = (array) $filters['device_type_id'];
            $q->whereIn('device_type_id', $typeIds);
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('device_model.filters.name')),
            FilterDefinition::select(
                'device_type_id',
                __('device_model.filters.device_type_id'),
                FilterDefinition::fromQuery(DeviceType::class, 'id', 'name')
            ),
        ];
    }
}
