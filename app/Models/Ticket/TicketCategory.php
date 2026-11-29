<?php

namespace App\Models\Ticket;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\Concerns\HasLocalizedJsonName;
use App\Models\Department\Department;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketCategory extends Model
{
    use HasAvailableFilters, HasLocalizedJsonName, SoftDeletes;

    protected $fillable = [
        'department_id',
        'name',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function subCategories(): HasMany
    {
        return $this->hasMany(TicketSubCategory::class, 'category_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'category_id');
    }

    public function scopeFilter(Builder $query, array $filters = []): void
{
    $search = $filters['search'] ?? $filters['name'] ?? null;

    $query->when($search, function (Builder $q, string $search) {
        $locale = app()->getLocale();
        $searchTerm = '%' . $search . '%';

        $q->where(function (Builder $sub) use ($searchTerm, $locale) {
            $sub->where("name->{$locale}", 'like', $searchTerm)
                ->orWhere('name->ar', 'like', $searchTerm)
                ->orWhere('name->en', 'like', $searchTerm);
        });
    });

    $query->when($filters['department_id'] ?? null, function (Builder $q, $departmentIds) {
        if (is_string($departmentIds)) {
            $departmentIds = explode(',', $departmentIds);
        }

        $departmentIds = array_filter((array) $departmentIds);

        if (! empty($departmentIds)) {
            $q->whereIn('department_id', $departmentIds);
        }
    });

    $query->when(! empty($filters['with_department']), function (Builder $q) {
        $q->with('department');
    });

    $query->when(! empty($filters['with_sub_categories']), function (Builder $q) {
        $q->with('subCategories');
    });
}

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::select(
                'department_id',
                __('ticket.filters.department_id'),
                FilterDefinition::fromQuery(Department::class, 'id', 'name')
            ),
        ];
    }
}