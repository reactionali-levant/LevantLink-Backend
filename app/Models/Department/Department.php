<?php

namespace App\Models\Department;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketCategory;
use App\Models\User\User;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use SoftDeletes, HasAvailableFilters;

    protected $fillable = [
        'name',
        'manager_id',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function ticketCategories(): HasMany
    {
        return $this->hasMany(TicketCategory::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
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
            return $names['ar'] ?? $names['en'] ?? reset($names) ?? '';
        }

        return is_string($value) ? $value : '';
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $name = $filters['name'] ?? null;

        $query->when($name, function (Builder $q, string $name) {
            $locale = app()->getLocale();
            $nameTerm = '%' . mb_strtolower($name) . '%';

            $q->where(function (Builder $sub) use ($nameTerm, $locale) {
                $sub->whereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$."))) LIKE ?', [$nameTerm])
                    ->orWhereRaw("LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, \"$.{$locale}\"))) LIKE ?", [$nameTerm])
                    ->orWhereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$.en"))) LIKE ?', [$nameTerm])
                    ->orWhereRaw('LOWER(JSON_UNQUOTE(JSON_EXTRACT(name, "$.ar"))) LIKE ?', [$nameTerm]);
            });
        });

        $query->when($filters['manager_id'] ?? null, function (Builder $q, int $managerId) {
            $q->where('manager_id', $managerId);
        });

        $query->when(! empty($filters['with_manager']), function (Builder $q) {
            $q->with('manager');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('department.filters.name')),
        ];
    }
}
