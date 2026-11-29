<?php

namespace App\Models\Warehouse;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\Device;
use App\Models\Order\Order;
use App\Models\Region\Area;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'name',
        'area_id',
        'is_active',
    ];

    protected $casts = [
        'name'      => 'array',
        'is_active' => 'boolean',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class)->withTrashed();
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getNameAttribute(mixed $value): string
    {
        if (empty($value)) {
            return '';
        }

        $names = is_array($value) ? $value : json_decode((string) $value, true);

        if (is_array($names)) {
            $locale = app()->getLocale();

            return $names[$locale]
                ?? $names['ar']
                ?? $names['en']
                ?? reset($names)
                ?? '';
        }

        return is_string($value) ? $value : '';
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['name'] ?? $filters['search'] ?? null, function (Builder $q, $names) {
            $locale = app()->getLocale();
            $nameArray = (array) $names;

            $q->where(function (Builder $subQuery) use ($nameArray, $locale) {
                foreach ($nameArray as $name) {
                    $subQuery->orWhere(function (Builder $innerQuery) use ($name, $locale) {
                        $innerQuery->where('name', 'like', "%{$name}%")
                            ->orWhere("name->{$locale}", 'like', "%{$name}%")
                            ->orWhere('name->ar', 'like', "%{$name}%")
                            ->orWhere('name->en', 'like', "%{$name}%");
                    });
                }
            });
        });

        $query->when(isset($filters['area_id']) && $filters['area_id'] !== '', function (Builder $q) use ($filters) {
            $areas = (array) $filters['area_id'];
            $q->whereIn('area_id', $areas);
        });

        $query->when(isset($filters['is_active']) && $filters['is_active'] !== '', function (Builder $q) use ($filters) {
            $rawValues = (array) $filters['is_active'];
            $activeStatuses = [];

            foreach ($rawValues as $val) {
                if (in_array($val, ['نشط', 'active', '1', 1, true, 'true'], true)) {
                    $activeStatuses[] = true;
                } elseif (in_array($val, ['غير نشط', 'inactive', '0', 0, false, 'false'], true)) {
                    $activeStatuses[] = false;
                } else {
                    $activeStatuses[] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
                }
            }

            $q->whereIn('is_active', array_unique($activeStatuses));
        });

        $query->when(! empty($filters['with_area']), function (Builder $q) {
            $q->with('area');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('warehouse.filters.name')),
            FilterDefinition::select(
                'area_id',
                __('warehouse.filters.area_id'),
                FilterDefinition::fromQuery(Area::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'is_active',
                __('warehouse.filters.is_active'),
                [
                    '1' => __('warehouse.common.active'),
                    '0' => __('warehouse.common.inactive'),
                ]
            ),
        ];
    }
}