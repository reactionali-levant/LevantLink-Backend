<?php

namespace App\Models\User;

use App\Enums\UserStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Department\Department;
use App\Models\Invoice\Invoice;
use App\Models\Order\OrderLog;
use App\Models\Supplier\Supplier;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketSubscriber;
use App\Support\FilterDefinition;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, HasRoles, HasAvailableFilters, SoftDeletes;

    protected $guard_name = 'api';

    protected $attributes = [
        'status' => UserStatusEnum::ACTIVE->value,
    ];

    /**
     * Override default factory resolution for custom model namespace.
     */
    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'username',
        'mobile',
        'status',
        'department_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'status'            => UserStatusEnum::class,
        ];
    }

    public function isDisabled(): bool
    {
        return $this->status === UserStatusEnum::DISABLED;
    }

    public function supplier(): HasOne
    {
        return $this->hasOne(Supplier::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function managedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'manager_id');
    }

    public function orderLogs(): HasMany
    {
        return $this->hasMany(OrderLog::class, 'created_by_id');
    }

    public function ownedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'owner_id');
    }

    public function ticketSubscriptions(): HasMany
    {
        return $this->hasMany(TicketSubscriber::class, 'user_id');
    }

    public function paidInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'paid_by_id');
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['search'] ?? null, function (Builder $q, string $search) {
            $q->where(function (Builder $sub) use ($search) {
                $sub->where('name', 'like', '%' . $search . '%')
                    ->orWhere('username', 'like', '%' . $search . '%');
            });
        });

        $query->when($filters['name'] ?? null, function (Builder $q, string $name) {
            $q->where('name', 'like', '%' . $name . '%');
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];

            $validValues = array_filter(array_map(function ($status) {
                if ($status instanceof UserStatusEnum) {
                    return $status->value;
                }

                return UserStatusEnum::tryFrom($status)?->value ?? $status;
            }, $statuses));

            if (! empty($validValues)) {
                $q->whereIn('status', $validValues);
            }
        });

        $query->when($filters['mobile'] ?? null, function (Builder $q, string $mobile) {
            $q->where('mobile', 'like', '%' . $mobile . '%');
        });

        $query->when(isset($filters['department_id']) && $filters['department_id'] !== '', function (Builder $q) use ($filters) {
            $departmentIds = (array) $filters['department_id'];
            $q->whereIn('department_id', $departmentIds);
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text('name', __('user.filters.name')),
            FilterDefinition::select(
                'status',
                __('user.filters.status'),
                FilterDefinition::fromEnum(UserStatusEnum::class)
            ),
            FilterDefinition::text('mobile', __('user.filters.mobile')),
            FilterDefinition::select(
                'department_id',
                __('user.filters.department_id'),
                FilterDefinition::fromQuery(Department::class, 'id', 'name')
            ),
        ];
    }
}
