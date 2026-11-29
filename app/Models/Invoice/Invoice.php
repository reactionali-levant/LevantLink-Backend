<?php

namespace App\Models\Invoice;

use App\Enums\InvoiceDiscountTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Billing\Transaction;
use App\Models\Classification\Classification;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\DeviceAccount;
use App\Models\Order\Order;
use App\Models\User\Customer;
use App\Models\User\User;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Invoice extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'classification_id',
        'parent_id',
        'device_account_id',
        'invoice_type_id',
        'invoice_status_id',
        'real_total',
        'total',
        'due_at',
        'discount_type',
        'discount',
        'paid_at',
        'paid_by_id',
        'note'
    ];

    protected $casts = [
        'due_at'        => 'datetime',
        'paid_at'       => 'datetime',
        'total'         => 'decimal:2',
        'real_total'    => 'decimal:2',
        'discount'      => 'decimal:2',
        'discount_type' => InvoiceDiscountTypeEnum::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function groupedInvoices(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_id')->withTrashed();
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class)->withTrashed();
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(InvoiceType::class, 'invoice_type_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(InvoiceStatus::class, 'invoice_status_id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    public function order(): HasOne
    {
        return $this->hasOne(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        $query->when(isset($filters['id']) && $filters['id'] !== '', function (Builder $q) use ($filters) {
            $q->where('id', $filters['id']);
        });

        $query->when(isset($filters['parent_id']) && $filters['parent_id'] !== '', function (Builder $q) use ($filters) {
            $q->where('parent_id', $filters['parent_id']);
        });

        $query->when(isset($filters['customer_name']) && $filters['customer_name'] !== '', function (Builder $q) use ($filters) {
            $customerName = $filters['customer_name'];
            $q->whereHas('customer', function (Builder $c) use ($customerName) {
                $c->where('full_name', 'like', '%' . $customerName . '%');
            });
        });

        $query->when($filters['customer_id'] ?? null, fn(Builder $q, $id) => $q->where('customer_id', $id));

        $query->when($filters['customer_device_id'] ?? null, function (Builder $q, $customerDeviceId) {
            $q->where(function (Builder $inner) use ($customerDeviceId) {
                $inner->whereHas('deviceAccount', function (Builder $account) use ($customerDeviceId) {
                    $account->where('customer_device_id', $customerDeviceId);
                })->orWhereHas('order', function (Builder $order) use ($customerDeviceId) {
                    $order->where('customer_device_id', $customerDeviceId);
                });
            });
        });

        $query->when(isset($filters['classification_id']) && $filters['classification_id'] !== '', function (Builder $q) use ($filters) {
            $q->whereIn('classification_id', (array) $filters['classification_id']);
        });

        $query->when(isset($filters['device_account_id']) && $filters['device_account_id'] !== '', function (Builder $q) use ($filters) {
            $deviceAccountIds = (array) $filters['device_account_id'];
            $q->whereIn('device_account_id', $deviceAccountIds);
        });

        $query->when(isset($filters['is_paid']) && $filters['is_paid'] !== '', function (Builder $q) use ($filters) {
            $isPaid = filter_var($filters['is_paid'], FILTER_VALIDATE_BOOLEAN);
            $isPaid ? $q->whereNotNull('paid_at') : $q->whereNull('paid_at');
        });

        $query->when(isset($filters['invoice_type_id']) && $filters['invoice_type_id'] !== '', function (Builder $q) use ($filters) {
            $typeIds = (array) $filters['invoice_type_id'];
            $q->whereIn('invoice_type_id', $typeIds);
        });

        $query->when(isset($filters['invoice_status_id']) && $filters['invoice_status_id'] !== '', function (Builder $q) use ($filters) {
            $statusIds = (array) $filters['invoice_status_id'];
            $q->whereIn('invoice_status_id', $statusIds);
        });

        $query->when(! empty($filters['with_customer']), fn(Builder $q) => $q->with('customer'))
            ->when(! empty($filters['with_classification']), fn(Builder $q) => $q->with('classification'))
            ->when(! empty($filters['with_paid_by']), fn(Builder $q) => $q->with('paidBy'))
            ->when(! empty($filters['with_device_account']), fn(Builder $q) => $q->with('deviceAccount'))
            ->when(! empty($filters['with_type']), fn(Builder $q) => $q->with('type'))
            ->when(! empty($filters['with_status']), fn(Builder $q) => $q->with('status'))
            ->when(! empty($filters['with_transaction']), fn(Builder $q) => $q->with('transaction'))
            ->when(! empty($filters['with_order']), fn(Builder $q) => $q->with('order'))
            ->when(! empty($filters['with_items']), fn(Builder $q) => $q->with('items'));
    }

    public static function getAvailableFilters(): array
    {
        $classificationOptions = Classification::all()->map(function ($classification) {
            $rawName = $classification->getRawOriginal('name');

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
                'key'   => $classification->id,
                'value' => (string) ($name ?? ''),
            ];
        })->values()->toArray();

        $typeOptions = collect(InvoiceTypeEnum::cases())->map(fn($type) => [
            'key'   => $type->id(),
            'value' => $type->label(),
        ])->values()->toArray();

        $statusOptions = collect(InvoiceStatusEnum::cases())->map(fn($status) => [
            'key'   => $status->id(),
            'value' => $status->label(),
        ])->values()->toArray();

        return [
            FilterDefinition::text(
                'id',
                __('invoice.filters.id')
            ),
            FilterDefinition::text(
                'customer_name',
                __('invoice.filters.customer_name')
            ),
            FilterDefinition::select(
                'classification_id',
                __('invoice.filters.classification_id'),
                $classificationOptions
            ),

            FilterDefinition::select(
                'is_paid',
                __('invoice.filters.is_paid'),
                [
                    ['key' => '1', 'value' => __('invoice.filters.paid')],
                    ['key' => '0', 'value' => __('invoice.filters.unpaid')],
                ]
            ),

            FilterDefinition::select(
                'invoice_type_id',
                __('invoice.filters.invoice_type_id'),
                $typeOptions
            ),

            FilterDefinition::select(
                'invoice_status_id',
                __('invoice.filters.invoice_status_id'),
                $statusOptions
            ),
        ];
    }

    public static function filterKeys(): array
    {
        return array_merge(array_column(static::getAvailableFilters(), 'name'), ['customer_device_id']);
    }

    protected function subtotal(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->relationLoaded('items')) {
                    return (float) $this->items->sum(fn($item) => $item->price * $item->quantity);
                }

                return (float) $this->items()->sum(DB::raw('price * quantity'));
            }
        );
    }

    public function totalAfterDiscount(float $subtotal): float
    {
        $discount = (float) $this->discount;

        return match ($this->discount_type) {
            InvoiceDiscountTypeEnum::FIXED_AMOUNT => max(0, $subtotal - $discount),
            InvoiceDiscountTypeEnum::PERCENTAGE => max(0, $subtotal - $subtotal * ($discount / 100)),
            default => $subtotal,
        };
    }

    protected static function booted()
    {
        static::saving(function ($invoice) {
            $subtotal = $invoice->subtotal;

            if ($subtotal == 0 && $invoice->isClean('total') && $invoice->total > 0) {
                return;
            }

            $discount = (float) ($invoice->discount ?? 0);

            if ($discount > 0) {
                if ($invoice->discount_type !== null) {
                    $invoice->total = $invoice->totalAfterDiscount($subtotal);
                }
            } else {
                $invoice->total = $subtotal > 0 ? $subtotal : $invoice->total;
            }
        });
    }
}
