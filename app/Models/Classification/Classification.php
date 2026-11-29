<?php

namespace App\Models\Classification;

use App\Enums\CustomerTypeEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Classification extends Model
{
    use HasAvailableFilters;

    public const AGENCIES_DIRECT = 'direct';
    public const AGENCIES_NESTED = 'nested';

    protected $fillable = [
        'name',
        'balance',
        'parent_id',
        'agency_structure',
    ];

    protected $casts = [
        'name'    => 'array',
        'balance' => 'decimal:2',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function agencies(): HasMany
    {
        return $this->customers()->where('type', CustomerTypeEnum::GOVERNMENT_AGENCY);
    }

    public function scopedAgencies(): Builder
    {
        $classificationIds = [$this->id];

        if ($this->parent_id === null && $this->agency_structure !== self::AGENCIES_DIRECT) {
            $descendantIds = array_slice($this->descendantAndSelfIds(), 1);
            if ($this->agency_structure === self::AGENCIES_NESTED || $descendantIds !== []) {
                $classificationIds = $descendantIds;
            }
        }

        return Customer::query()
            ->where('type', CustomerTypeEnum::GOVERNMENT_AGENCY)
            ->whereIn('classification_id', $classificationIds);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function descendantAndSelfIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];

        while ($frontier !== []) {
            $children = self::query()
                ->whereIn('parent_id', $frontier)
                ->pluck('id')
                ->all();

            $frontier = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $frontier);
        }

        return $ids;
    }

    public function getNameAttribute(mixed $value): mixed
    {
        if (empty($value)) {
            return [];
        }

        $names = is_array($value) ? $value : json_decode($value, true);

        if (is_string($names)) {
            $names = json_decode($names, true);
        }

        return is_array($names) ? $names : [];
    }

    public function getTranslatedNameAttribute(): string
    {
        $names = $this->name;

        if (is_array($names)) {
            $locale = app()->getLocale();
            return $names[$locale] ?? $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($names) ? $names : '';
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $name = $filters['name'] ?? null;

        $query->when($name, function (Builder $q, string $name) {
            $locale = app()->getLocale();

            $q->where(function (Builder $sub) use ($name, $locale) {
                $sub->where("name->{$locale}", 'like', '%' . $name . '%')
                    ->orWhere('name->ar', 'like', '%' . $name . '%')
                    ->orWhere('name->en', 'like', '%' . $name . '%');
            });
        });

        $query->when(array_key_exists('parent_id', $filters) && $filters['parent_id'] !== '', function (Builder $q) use ($filters) {
            if (is_null($filters['parent_id']) || $filters['parent_id'] === 'null') {
                $q->whereNull('parent_id');
            } else {
                $parentIds = (array) $filters['parent_id'];
                $q->whereIn('parent_id', $parentIds);
            }
        });
        $onlyParent = $filters['only_parent'] ?? null;
        $query->when($onlyParent, function (Builder $q) use ($onlyParent) {
           $q->whereNull('parent_id');
        });
        $query->when(! empty($filters['with_children']), function (Builder $q) {
            $q->with('children');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('classification.filters.name'))
        ];
    }
}
