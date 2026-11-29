<?php

namespace App\Models\Region;

use App\Models\Concerns\HasAvailableFilters;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    public function getNameAttribute(mixed $value): string
    {
        if (empty($value)) {
            return '';
        }

        $names = is_array($value) ? $value : json_decode((string) $value, true);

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
        $search = $filters['search'] ?? $filters['name'] ?? null;

        $query->when(isset($search) && $search !== '', function (Builder $q) use ($search) {
            $locale = app()->getLocale();
            $searchValues = (array) $search;

            $q->where(function (Builder $sub) use ($searchValues, $locale) {
                foreach ($searchValues as $term) {
                    $sub->orWhere('name', 'like', '%' . $term . '%')
                        ->orWhere("name->{$locale}", 'like', '%' . $term . '%')
                        ->orWhere('name->en', 'like', '%' . $term . '%')
                        ->orWhere('name->ar', 'like', '%' . $term . '%');
                }
            });
        });

        $query->when(isset($filters['code']) && $filters['code'] !== '', function (Builder $q) use ($filters) {
            $codes = (array) $filters['code'];
            $q->whereIn('code', $codes);
        });

        $query->when(! empty($filters['with_areas']), function (Builder $q) {
            $q->with('areas');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text(
                'name',
                __('region.filters.city_name')
            ),

            FilterDefinition::text(
                'code',
                __('region.filters.city_code')
            ),
        ];
    }
}
