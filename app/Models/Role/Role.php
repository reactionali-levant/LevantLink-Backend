<?php

namespace App\Models\Role;

use App\Models\Concerns\HasAvailableFilters;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasAvailableFilters;

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->where('guard_name', 'api');

        $query->when($filters['name'] ?? null, function (Builder $q, string $search) {
            $q->where('name', 'like', '%' . $search . '%');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('user.filters.name')),
        ];
    }
}
