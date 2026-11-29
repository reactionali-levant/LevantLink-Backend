<?php

namespace App\Models\User;

use App\Enums\CustomerTypeEnum;
use App\Models\Billing\Transaction;
use App\Models\Classification\Classification;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Region\Area;
use App\Models\Service\Service;
use App\Models\Ticket\Ticket;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Customer extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'full_name',
        'email',
        'mobile',
        'email_verified_at',
        'area_id',
        'address',
        'type',
        'balance',
        'classification_id',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'balance'           => 'decimal:2',
        'type'              => CustomerTypeEnum::class,
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class)->withTrashed();
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class);
    }


    public function customerDevices(): HasMany
    {
        return $this->hasMany(CustomerDevice::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function deviceAccounts(): HasMany
    {
        return $this->hasMany(DeviceAccount::class);
    }

    public function services(): HasManyThrough
    {
        return $this->hasManyThrough(
            Service::class,
            DeviceAccount::class,
            (new DeviceAccount())->customer()->getForeignKeyName(),
            'id',
            $this->getKeyName(),
            'id'
        );
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['search'] ?? null, function (Builder $q, string $search) {
            $q->where(function (Builder $sub) use ($search) {
                $sub->where('full_name', 'like', '%' . $search . '%');
            });
        });

        $query->when($filters['full_name'] ?? null, function (Builder $q, string $fullName) {
            $q->where('full_name', 'like', '%' . $fullName . '%');
        });

        $query->when($filters['email'] ?? null, function (Builder $q, string $email) {
            $q->where('email', 'like', '%' . $email . '%');
        });

        $query->when($filters['mobile'] ?? null, function (Builder $q, string $mobile) {
            $q->where('mobile', 'like', '%' . $mobile . '%');
        });

        $query->when(isset($filters['area_id']) && $filters['area_id'] !== '', function (Builder $q) use ($filters) {
            $areaIds = (array) $filters['area_id'];
            $q->whereIn('area_id', $areaIds);
        });

        $query->when(isset($filters['type']) && $filters['type'] !== '', function (Builder $q) use ($filters) {
            $types = (array) $filters['type'];

            $typeValues = array_map(function ($type) {
                return $type instanceof CustomerTypeEnum ? $type->value : $type;
            }, $types);

            $q->whereIn('type', $typeValues);
        });

        $query->when(isset($filters['classification_id']) && $filters['classification_id'] !== '', function (Builder $q) use ($filters) {
            $classificationIds = (array) $filters['classification_id'];
            $q->whereIn('classification_id', $classificationIds);
        });

        $query->when(! empty($filters['with_area']), function (Builder $q) {
            $q->with('area');
        });

        $query->when(! empty($filters['with_device_accounts']), function (Builder $q) {
            $q->with('deviceAccounts.subscriptions');
        });

        $query->when(! empty($filters['with_classification']), function (Builder $q) {
            $q->with('classification');
        });

        $query->when(! empty($filters['with_transactions']), function (Builder $q) {
            $q->with('transactions');
        });
    }

    public static function getAvailableFilters(): array
    {
//        $classificationOptions = Classification::all()->map(function ($classification) {
//            $rawName = $classification->getRawOriginal('name');
//
//            $name = null;
//            if (is_array($rawName)) {
//                $name = $rawName[app()->getLocale()] ?? $rawName['ar'] ?? $rawName['en'] ?? '';
//            } elseif (is_string($rawName) && $rawName !== '') {
//                $decoded = json_decode($rawName, true);
//                if (is_array($decoded)) {
//                    $name = $decoded[app()->getLocale()] ?? $decoded['ar'] ?? $decoded['en'] ?? '';
//                } else {
//                    $name = $rawName;
//                }
//            }
//
//            return [
//                'key'   => $classification->id,
//                'value' => (string) ($name ?? ''),
//            ];
//        })->values()->toArray();

        $areaOptions = Area::all()->map(function ($area) {
            $rawName = $area->getRawOriginal('name') ?? $area->name;

            $name = null;
            if (is_array($rawName)) {
                $name = $rawName[app()->getLocale()] ?? $rawName['ar'] ?? $rawName['en'] ?? '';
            } elseif (is_string($rawName) && $rawName !== '') {
                $decoded = json_decode($rawName, true);
                if (is_array($decoded)) {
                    $name = $decoded[app()->getLocale()] ?? $decoded['ar'] ?? $decoded['en'] ?? '';
                } else {
                    $name = $rawName;
                }
            }

            return [
                'key'   => $area->id,
                'value' => (string) ($name ?? ''),
            ];
        })->values()->toArray();

        $customerTypeOptions = collect([
            CustomerTypeEnum::PERSON,
            CustomerTypeEnum::COMPANY,
        ])->map(fn($type) => [
            'key'   => $type->value,
            'value' => $type->filterLabel(),
        ])->values()->toArray();

        return [
            FilterDefinition::text('full_name', __('customer.filters.full_name')),
            FilterDefinition::text('email', __('customer.filters.email')),
            FilterDefinition::text('mobile', __('customer.filters.mobile')),
            FilterDefinition::select(
                'area_id',
                __('customer.filters.area_id'),
                $areaOptions
            ),
            FilterDefinition::select(
                'type',
                __('customer.filters.type'),
                $customerTypeOptions
            ),
        ];
    }
}
