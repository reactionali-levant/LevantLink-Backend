<?php

namespace App\Models\Device;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Invoice\Invoice;
use App\Models\Service\Service;
use App\Models\Ticket\Ticket;
use App\Models\User\Customer;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DeviceAccount extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'customer_device_id',
        'status',
        'expiry',
        'join_date',
        'billing_account',
        'acc_number',
        'account_number',
        'alameen_code',
        'financial_status',
        'financial_value_amount',
        'payment_due_date',
        'payment_date',
    ];

    protected $casts = [
        'expiry' => 'datetime',
        'join_date' => 'date',
        'payment_due_date' => 'date',
        'payment_date' => 'integer',
        'financial_value_amount' => 'decimal:2',
        'status' => DeviceAccountsStatusEnum::class,
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function customerDevice()
    {
        return $this->belongsTo(CustomerDevice::class)->withTrashed();
    }

    /**
     * st-helper named this classificationRecord on StarlinkAccount.
     * Mapped through the customer until a dedicated hierarchy lands.
     */
    public function getClassificationRecordAttribute(): ?object
    {
        $classification = $this->customer?->classification;
        if ($classification === null) {
            return null;
        }

        return (object) [
            'id' => $classification->id,
            'name' => $classification->name['ar'] ?? $classification->name['en'] ?? $classification->translated_name,
        ];
    }

    /** Entity hierarchy is not ported yet — invoice rows stay unclassified on this axis. */
    public function getEntityRecordAttribute(): ?object
    {
        return null;
    }

    public function baseSubscription(): HasOne
    {
        return $this->hasOne(DeviceAccountService::class)
            ->where('is_base_service', true);
    }
    public function deviceAccountServices()
    {
        return $this->hasMany(DeviceAccountService::class, 'device_account_id');
    }

    public function subscriptions()
    {
        return $this->belongsToMany(
            Service::class,
            'device_account_services',
            'device_account_id',
            'subscription_id'
        );
    }
    public function latestCancelledInvoice()
    {
        return $this->hasOne(Invoice::class, 'device_account_id', 'id')
            ->where('invoice_status_id', InvoiceStatusEnum::CANCELLED->value)
            ->latest('id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when($filters['customer_id'] ?? null, function (Builder $q, $customerId) {
            $q->where('customer_id', $customerId);
        });

        $query->when($filters['customer_device_id'] ?? null, function (Builder $q, $deviceId) {
            $q->where('customer_device_id', $deviceId);
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];
            $statusValues = array_map(fn($s) => $s instanceof DeviceAccountsStatusEnum ? $s->value : $s, $statuses);
            $q->whereIn('status', $statusValues);
        });

        $query->when(filter_var($filters['with_customer'] ?? false, FILTER_VALIDATE_BOOLEAN), function (Builder $q) {
            $q->with('customer');
        });

        $query->when(filter_var($filters['with_customer_device'] ?? false, FILTER_VALIDATE_BOOLEAN), function (Builder $q) {
            $q->with('customerDevice');
        });
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::select(
                'status',
                __('device_account.filters.status'),
                FilterDefinition::fromEnum(DeviceAccountsStatusEnum::class)
            ),
        ];
    }
}
