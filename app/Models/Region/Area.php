<?php

namespace App\Models\Region;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\User\Customer;
use App\Models\Warehouse\Warehouse;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'city_id',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class)->withTrashed();
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function getNameAttribute($value): string
    {
        $names = is_array($value) ? $value : json_decode($value ?? '', true);

        if (is_array($names)) {
            $locale = app()->getLocale();
            return $names[$locale] ?? $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($value) ? $value : '';
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $search = $filters['name'] ?? $filters['search'] ?? null;

        $query->when(isset($search) && $search !== '', function (Builder $q) use ($search) {
            $locale = app()->getLocale();
            $searchValues = (array) $search;

            $q->where(function (Builder $sub) use ($searchValues, $locale) {
                foreach ($searchValues as $term) {
                    $sub->orWhere("name->{$locale}", 'like', '%' . $term . '%')
                        ->orWhere('name->en', 'like', '%' . $term . '%')
                        ->orWhere('name->ar', 'like', '%' . $term . '%');
                }
            });
        });

        $query->when(isset($filters['code']) && $filters['code'] !== '', function (Builder $q) use ($filters) {
            $codes = (array) $filters['code'];
            $q->whereIn('code', $codes);
        });

        $cityFilter = $filters['city_id'] ?? $filters['city'] ?? null;

        $query->when(isset($cityFilter) && $cityFilter !== '', function (Builder $q) use ($cityFilter) {
            $cityValues = array_filter((array) $cityFilter);

            if (empty($cityValues)) {
                return;
            }

            if (ctype_digit((string) reset($cityValues)) || is_int(reset($cityValues))) {
                $q->whereIn('city_id', $cityValues);
            } else {
                $q->whereHas('city', function (Builder $cityQuery) use ($cityValues) {
                    $locale = app()->getLocale();
                    $cityQuery->where(function (Builder $sub) use ($cityValues, $locale) {
                        foreach ($cityValues as $term) {
                            $sub->orWhere("name->{$locale}", 'like', '%' . $term . '%')
                                ->orWhere('name->ar', 'like', '%' . $term . '%')
                                ->orWhere('name->en', 'like', '%' . $term . '%');
                        }
                    });
                });
            }
        });

        $query->when(! empty($filters['with_city']), function (Builder $q) {
            $q->with('city');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text(
                'name',
                __('region.filters.name')
            ),

            FilterDefinition::text(
                'code',
                __('region.filters.code')
            ),

            FilterDefinition::select(
                'city_id',
                __('region.filters.city_id'),
                FilterDefinition::fromQuery(City::class, 'id', 'name')
            ),
        ];
    }
}
