<?php

namespace App\Models\Billing;

use App\Enums\PaymentWayStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentWay extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'name',
        'status',
    ];

    protected $casts = [
        'name'   => 'array',
        'status' => PaymentWayStatusEnum::class,
    ];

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

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $name = $filters['name'] ?? null;

        $query->when($name, function (Builder $q, string $name) {
            $locale = app()->getLocale();

            $q->where(function (Builder $sub) use ($name, $locale) {
                $sub->where('name', 'like', '%' . $name . '%')
                    ->orWhere("name->{$locale}", 'like', '%' . $name . '%')
                    ->orWhere('name->ar', 'like', '%' . $name . '%')
                    ->orWhere('name->en', 'like', '%' . $name . '%');
            });
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];
            $q->whereIn('status', $statuses);
        });

        $query->when(! empty($filters['with_transactions']), function (Builder $q) {
            $q->with('transactions');
        });

        $query->when(! empty($filters['with_transactions_count']), function (Builder $q) {
            $q->withCount('transactions');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('payment_way.filters.name')),
            FilterDefinition::select(
                'status',
                __('payment_way.filters.status'),
                FilterDefinition::fromEnum(PaymentWayStatusEnum::class)
            ),
        ];
    }
}
