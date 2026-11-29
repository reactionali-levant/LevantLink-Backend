<?php

namespace App\Models\Ticket;

use App\Models\Concerns\HasAvailableFilters;
use App\Models\Concerns\HasLocalizedJsonName;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketSubCategory extends Model
{
    use HasAvailableFilters, HasLocalizedJsonName, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
    ];

    protected $casts = [
        'name' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id')->withTrashed();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'sub_category_id');
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['category_id'] ?? null, function (Builder $q, $categoryId) {
            $q->where('category_id', $categoryId);
        });

        $search = $filters['search'] ?? $filters['name'] ?? null;

        $query->when($search, function (Builder $q, string $search) {
            $locale = app()->getLocale();
            $searchTerm = '%' . mb_strtolower($search) . '%';

            $q->where(function (Builder $sub) use ($searchTerm, $locale) {
                $sub->whereRaw('LOWER(name->>?) LIKE ?', ["$.{$locale}", $searchTerm])
                    ->orWhereRaw('LOWER(name->>"$.ar") LIKE ?', [$searchTerm])
                    ->orWhereRaw('LOWER(name->>"$.en") LIKE ?', [$searchTerm]);
            });
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('search', __('ticket.filters.search')),
            FilterDefinition::select(
                'category_id',
                __('ticket.filters.category_id'),
                FilterDefinition::fromQuery(TicketCategory::class, 'id', 'name')
            ),
        ];
    }
}