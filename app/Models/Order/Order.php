<?php

namespace App\Models\Order;

use App\Enums\DeviceAccountsStatusEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Concerns\HasAvailableFilters;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Models\Warehouse\Warehouse;
use App\Support\FilterDefinition;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Log;

class Order extends Model
{
    use HasAvailableFilters, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'warehouse_id',
        'order_type_id',
        'status_id',
        'invoice_id',
        'cancel_note',
        'account_id',
        'customer_device_id',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function orderType(): BelongsTo
    {
        return $this->belongsTo(OrderType::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(OrderStatus::class, 'status_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class, 'account_id');
    }

    public function customerDevice(): BelongsTo
    {
        return $this->belongsTo(CustomerDevice::class, 'customer_device_id');
    }

    public function customerDevices(): HasMany
    {
        return $this->hasMany(CustomerDevice::class, 'order_id');
    }

    public function orderUpdates(): HasMany
    {
        return $this->hasMany(OrderUpdate::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(OrderLog::class);
    }

    public function orderPurchases(): HasMany
    {
        return $this->hasMany(OrderPurchase::class);
    }

    public function previousCancelledInvoice(): HasOne
    {
        $relation = $this->hasOne(Invoice::class, 'device_account_id', 'account_id')
            ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
            ->where('invoice_status_id', InvoiceStatusEnum::CANCELLED->id())
            ->latest('id');

        if ($this->invoice_id) {
            $relation->where('invoices.id', '!=', $this->invoice_id);
        }

        return $relation;
    }

    public function scopeFilter(Builder $query, array $filters = []): void
    {
        // الفلترة باسم الزبون
        $query->when(isset($filters['customer_name']) && $filters['customer_name'] !== '', function (Builder $q) use ($filters) {
            $customerName = $filters['customer_name'];
            $q->whereHas('customer', function (Builder $c) use ($customerName) {
                $c->where('full_name', 'like', '%' . $customerName . '%');
            });
        });

        // الفلترة برقم موبايل الزبون
        $query->when(isset($filters['mobile']) && $filters['mobile'] !== '', function (Builder $q) use ($filters) {
            $mobile = $filters['mobile'];
            $q->whereHas('customer', function (Builder $c) use ($mobile) {
                $c->where('mobile', 'like', '%' . $mobile . '%');
            });
        });

        $query->when($filters['customer_id'] ?? null, fn(Builder $q, $id) => $q->where('customer_id', $id));

        $query->when($filters['customer_device_id'] ?? null, fn(Builder $q, $id) => $q->where('customer_device_id', $id));

        $query->when(isset($filters['order_type_id']) && $filters['order_type_id'] !== '', function (Builder $q) use ($filters) {
            $typeIds = (array) $filters['order_type_id'];
            $q->whereIn('order_type_id', $typeIds);
        });

        $query->when(isset($filters['status_id']) && $filters['status_id'] !== '', function (Builder $q) use ($filters) {
            $statusIds = (array) $filters['status_id'];
            $q->whereIn('status_id', $statusIds);
        });

        $query->when(isset($filters['warehouse_id']) && $filters['warehouse_id'] !== '', function (Builder $q) use ($filters) {
            $warehouseIds = (array) $filters['warehouse_id'];
            $q->whereIn('warehouse_id', $warehouseIds);
        });

        $query->when(isset($filters['account_id']) && $filters['account_id'] !== '', function (Builder $q) use ($filters) {
            $accountIds = (array) $filters['account_id'];
            $q->whereIn('account_id', $accountIds);
        });

        $query->when(! empty($filters['with_customer']), fn(Builder $q) => $q->with('customer'))
            ->when(! empty($filters['with_order_type']), fn(Builder $q) => $q->with('orderType'))
            ->when(! empty($filters['with_status']), fn(Builder $q) => $q->with('status'))
            ->when(! empty($filters['with_invoice']), fn(Builder $q) => $q->with('invoice'))
            ->when(! empty($filters['with_account']), fn(Builder $q) => $q->with('account'))
            ->when(! empty($filters['with_customer_device']), fn(Builder $q) => $q->with('customerDevice'))
            ->when(! empty($filters['with_order_updates']), fn(Builder $q) => $q->with('orderUpdates'))
            ->when(! empty($filters['with_order_purchases']), fn(Builder $q) => $q->with('orderPurchases'))
            ->when(! empty($filters['with_logs']), fn(Builder $q) => $q->with(['logs.oldStatus', 'logs.newStatus', 'logs.createdBy']));
    }

    public static function getAvailableFilters(): array
    {
        return [
            FilterDefinition::text(
                'customer_name',
                __('order.filters.customer_name')
            ),
            FilterDefinition::select(
                'customer_id',
                __('order.filters.customer_id'),
                FilterDefinition::fromQuery(Customer::class, 'id', 'full_name')
            ),
            FilterDefinition::text(
                'mobile',
                __('order.filters.mobile')
            ),
            FilterDefinition::select(
                'order_type_id',
                __('order.filters.order_type_id'),
                FilterDefinition::fromQuery(OrderType::class, 'id', 'name')
            ),
            FilterDefinition::select(
                'status_id',
                __('order.filters.status_id'),
                FilterDefinition::fromQuery(OrderStatus::class, 'id', 'name')
            ),
        ];
    }

    public static function filterKeys(): array
    {
        return array_merge(array_column(static::getAvailableFilters(), 'name'), ['customer_device_id']);
    }
}
