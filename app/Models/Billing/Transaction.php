<?php

namespace App\Models\Billing;

use App\Enums\PaymentWayTypeEnum;
use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'amount',
        'note',
        'type',
        'customer_id',
        'status',
        'invoice_id',
        'cancel_note',
        'payment_way_id',
        'classification_id'
    ];

    protected $casts = [
        'payment_way_id' => PaymentWayTypeEnum::class,
        'amount' => 'decimal:2',
        'type'   => TransactionTypeEnum::class,
        'status' => TransactionStatusEnum::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function paymentWay(): BelongsTo
    {
        return $this->belongsTo(PaymentWay::class)->withTrashed();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when(isset($filters['type']) && $filters['type'] !== '', function (Builder $q) use ($filters) {
            $types = (array) $filters['type'];
            $q->whereIn('type', $types);
        });

        $query->when(isset($filters['status']) && $filters['status'] !== '', function (Builder $q) use ($filters) {
            $statuses = (array) $filters['status'];
            $q->whereIn('status', $statuses);
        });

        $query->when($filters['customer_id'] ?? null, function (Builder $q, $customerId) {
            $q->where('customer_id', $customerId);
        });

        $query->when(isset($filters['payment_way_id']) && $filters['payment_way_id'] !== '', function (Builder $q) use ($filters) {
            $q->whereIn('payment_way_id', (array) $filters['payment_way_id']);
        });

        $query->when($filters['invoice_id'] ?? null, function (Builder $q, $invoiceId) {
            $q->where('invoice_id', $invoiceId);
        });

        $query->when(isset($filters['classification_id']) && $filters['classification_id'] !== '', function (Builder $q) use ($filters) {
            $q->whereIn('classification_id', (array) $filters['classification_id']);
        });

        $query->when($filters['from_date'] ?? null, function (Builder $q, $fromDate) {
            $q->whereDate('created_at', '>=', $fromDate);
        });

        $query->when($filters['to_date'] ?? null, function (Builder $q, $toDate) {
            $q->whereDate('created_at', '<=', $toDate);
        });

        $query->when(! empty($filters['with_customer']), fn(Builder $q) => $q->with('customer'));
        $query->when(! empty($filters['with_payment_way']), fn(Builder $q) => $q->with('paymentWay'));
        $query->when(! empty($filters['with_invoice']), fn(Builder $q) => $q->with('invoice'));
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::select(
                'type',
                __('transaction.filters.type'),
                FilterDefinition::fromEnum(TransactionTypeEnum::class)
            ),
            FilterDefinition::select(
                'status',
                __('transaction.filters.status'),
                FilterDefinition::fromEnum(TransactionStatusEnum::class)
            ),
            FilterDefinition::select(
                'payment_way_id',
                __('transaction.filters.payment_way_id'),
                FilterDefinition::fromQuery(PaymentWay::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'classification_id',
                __('transaction.filters.classification_id'),
                FilterDefinition::fromQuery(Classification::class, 'id', 'name')
            ),
            FilterDefinition::date(
                'from_date',
                __('transaction.filters.from_date')
            ),
            FilterDefinition::date(
                'to_date',
                __('transaction.filters.to_date')
            ),
        ];
    }
}
