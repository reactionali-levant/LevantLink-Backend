<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProviderBillingInvoiceBatch extends Model
{
    use SoftDeletes;

    protected $table = 'provider_billing_invoice_batches';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'split_day_used' => 'integer',
            'entry_count' => 'integer',
            'classification_file_count' => 'integer',
            'unclassified_count' => 'integer',
            'revision' => 'integer',
            'total_customer_due_usd' => 'decimal:2',
            'generated_at' => 'datetime',
        ];
    }

    public function invoiceMonth(): BelongsTo
    {
        return $this->belongsTo(ProviderBillingInvoiceMonth::class, 'invoice_month_id');
    }

    /** The month this batch belongs to, read through its anchor. */
    public function billingMonth(): string
    {
        return (string) $this->invoiceMonth->billing_month;
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_user_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(ProviderBillingInvoiceBatchItem::class, 'batch_id');
    }
}
