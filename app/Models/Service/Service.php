<?php

namespace App\Models\Service;

use App\Enums\ServiceTypeEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\DeviceAccount;
use App\Models\User\Customer;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
{
    use SoftDeletes, HasAvailableFilters;

    protected $fillable = [
        'name',
        'type',
        'price',
        'registration_price',
        'upgrade_fee',
        'downgrade_fee',
        'change_fee',
    ];

    protected $casts = [
        'name'               => 'array',
        'type'               => ServiceTypeEnum::class,
        'price'              => 'decimal:2',
        'registration_price' => 'decimal:2',
        'upgrade_fee'        => 'decimal:2',
        'downgrade_fee'      => 'decimal:2',
        'change_fee'         => 'decimal:2',
    ];

    public function customers(): HasManyThrough
    {
        $deviceAccount = new DeviceAccount();

        return $this->hasManyThrough(
            Customer::class,
            DeviceAccount::class,
            $deviceAccount->customer()->getForeignKeyName(), 
            (new Customer())->getKeyName(),                  
            $this->getKeyName(),                             
            $deviceAccount->customer()->getForeignKeyName()  
        );
    }
    public function accounts(): BelongsToMany
    {
        return $this->belongsToMany(DeviceAccount::class, 'device_account_services', 'subscription_id', 'device_account_id')
            ->withTimestamps();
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
        $query->when($filters['search'] ?? $filters['name'] ?? null, function (Builder $q, string $search) {
            $locale = app()->getLocale();
            $searchTerm = '%' . mb_strtolower($search) . '%';

            $q->where(function (Builder $sub) use ($searchTerm, $locale) {
                $sub->whereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$."))) LIKE ?', [$searchTerm])
                    ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, \"$.{$locale}\"))) LIKE ?", [$searchTerm])
                    ->orWhereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$.en"))) LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$.ar"))) LIKE ?', [$searchTerm]);
            });
        });

        $query->when(isset($filters['type']) && $filters['type'] !== '', function (Builder $q) use ($filters) {
            $types = (array) $filters['type'];

            $validValues = array_filter(array_map(function ($type) {
                if ($type instanceof ServiceTypeEnum) {
                    return $type->value;
                }

                return ServiceTypeEnum::tryFrom($type)?->value ?? $type;
            }, $types));

            if (! empty($validValues)) {
                $q->whereIn('type', $validValues);
            }
        });

        $query->when($filters['min_price'] ?? null, function (Builder $q, $minPrice) {
            $q->where('price', '>=', $minPrice);
        });

        $query->when($filters['max_price'] ?? null, function (Builder $q, $maxPrice) {
            $q->where('price', '<=', $maxPrice);
        });

        $query->when(! empty($filters['with_customers_count']), function (Builder $q) {
            $q->withCount('accounts');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('service.filters.name')),
            FilterDefinition::select(
                'type',
                __('service.filters.type'),
                FilterDefinition::fromEnum(ServiceTypeEnum::class)
            ),
            FilterDefinition::text('min_price', __('service.filters.min_price')),
            FilterDefinition::text('max_price', __('service.filters.max_price')),
        ];
    }
}
