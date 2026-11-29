<?php

namespace App\Models\Device;

use App\Models\Concerns\HasAvailableFilters;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeviceType extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        "name",
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function deviceModels(): HasMany
    {
        return $this->hasMany(DeviceModel::class);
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
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('device_type.filters.name')),
        ];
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
}
