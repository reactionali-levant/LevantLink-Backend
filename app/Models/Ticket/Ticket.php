<?php

namespace App\Models\Ticket;

use App\Enums\TicketStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Department\Department;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\User\Customer;
use App\Models\User\User;
use App\Support\FilterDefinition;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'customer_device_id',
        'device_account_id',
        'owner_id',
        'category_id',
        'sub_category_id',
        'status_id',
        'department_id',
        'title',
        'description',
        'seen',
    ];

    protected $casts = [
        'seen' => 'boolean',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function customerDevice(): BelongsTo
    {
        return $this->belongsTo(CustomerDevice::class)->withTrashed();
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class)->withTrashed();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id')->withTrashed();
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id')->withTrashed();
    }

    public function subCategory(): BelongsTo
    {
        return $this->belongsTo(TicketSubCategory::class, 'sub_category_id')->withTrashed();
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TicketStatus::class, 'status_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withTrashed();
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class)->orderBy('id');
    }

    public function subscribers(): HasMany
    {
        return $this->hasMany(TicketSubscriber::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $ticketNumber = $filters['ticket_number'] ?? $filters['id'] ?? null;
        $query->when($ticketNumber, function (Builder $q, $ticketNumber) {
            $q->where('id', $ticketNumber);
        });

        $query->when($filters['start_date'] ?? null, function (Builder $q, string $startDate) {
            $q->where('created_at', '>=', Carbon::parse($startDate)->startOfDay());
        });

        $query->when($filters['end_date'] ?? null, function (Builder $q, string $endDate) {
            $q->where('created_at', '<=', Carbon::parse($endDate)->endOfDay());
        });

        $query->when($filters['updated_from'] ?? null, function (Builder $q, string $updatedFrom) {
            $q->where('updated_at', '>=', Carbon::parse($updatedFrom)->startOfDay());
        });

        $query->when($filters['updated_to'] ?? null, function (Builder $q, string $updatedTo) {
            $q->where('updated_at', '<=', Carbon::parse($updatedTo)->endOfDay());
        });

        $query->when($filters['category_id'] ?? null, function (Builder $q, $categoryId) {
            $q->where('category_id', $categoryId);
        });

        $query->when($filters['status_id'] ?? null, function (Builder $q, $statusId) {
            $q->where('status_id', $statusId);
        });

        $query->when($filters['department_id'] ?? null, function (Builder $q, $departmentId) {
            $q->where('department_id', $departmentId);
        });

        $query->when($filters['at_inbox_id'] ?? $filters['owner_id'] ?? null, function (Builder $q, $ownerId) {
            $q->where('owner_id', $ownerId);
        });

        $query->when($filters['customer_id'] ?? null, function (Builder $q, $customerId) {
            $q->where('customer_id', $customerId);
        });

        $query->when($filters['customer_device_id'] ?? null, function (Builder $q, $deviceId) {
            $q->where('customer_device_id', $deviceId);
        });

        $query->when($filters['device_account_id'] ?? null, function (Builder $q, $accountId) {
            $q->where('device_account_id', $accountId);
        });

        $query->when($filters['username'] ?? $filters['customer_name'] ?? null, function (Builder $q, string $name) {
            $q->whereHas('customer', fn(Builder $customer) => $customer->where('full_name', 'like', '%' . $name . '%'));
        });

        $query->when($filters['phone'] ?? $filters['mobile'] ?? null, function (Builder $q, string $mobile) {
            $q->whereHas('customer', fn(Builder $customer) => $customer->where('mobile', 'like', '%' . $mobile . '%'));
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::date('start_date', __('ticket.filters.start_date')),
            FilterDefinition::date('end_date', __('ticket.filters.end_date')),
            FilterDefinition::date('updated_from', __('ticket.filters.updated_from')),
            FilterDefinition::date('updated_to', __('ticket.filters.updated_to')),
            FilterDefinition::text('ticket_number', __('ticket.filters.ticket_number')),
            FilterDefinition::text('username', __('ticket.filters.username')),
            FilterDefinition::text('phone', __('ticket.filters.phone')),
            FilterDefinition::select(
                'department_id',
                __('ticket.filters.department_id'),
                FilterDefinition::fromQuery(Department::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'category_id',
                __('ticket.filters.category_id'),
                FilterDefinition::fromQuery(TicketCategory::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'at_inbox_id',
                __('ticket.filters.at_inbox_id'),
                FilterDefinition::fromQuery(User::class, 'id', 'username')
            ),
            FilterDefinition::select(
                'status_id',
                __('ticket.filters.status_id'),
                FilterDefinition::fromQuery(TicketStatus::class, 'id', 'name')
            ),
//            FilterDefinition::select(
//                'customer_device_id',
//                __('ticket.filters.customer_device_id'),
//                []
//            ),
//            FilterDefinition::select(
//                'device_account_id',
//                __('ticket.filters.device_account_id'),
//                []
//            ),
        ];
    }

    public static function getOwnerAvailableFilters(): array
    {
        return [
            FilterDefinition::text('username', __('ticket.filters.username')),
            FilterDefinition::select(
                'department_id',
                __('ticket.filters.department_id'),
                FilterDefinition::fromQuery(Department::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'category_id',
                __('ticket.filters.category_id'),
                FilterDefinition::fromQuery(TicketCategory::class, 'id', 'name')
            ),
            FilterDefinition::text('ticket_number', __('ticket.filters.ticket_number')),
        ];
    }

    public function isOpen(): bool
    {
        return (int) $this->status_id === TicketStatusEnum::OPEN->value;
    }
}
