<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\Classification\Classification;
use App\Support\Billing\MoneyCents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderBillingInvoiceBatchItem extends Model
{
    protected $table = 'provider_billing_invoice_batch_items';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'customer_due_usd' => 'decimal:2',
            'is_free' => 'boolean',
            'supplier_amount_minor' => 'integer',
            'supplier_baseline_minor' => 'integer',
            'sell_price_minor' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ProviderBillingInvoiceBatch::class, 'batch_id')->withTrashed();
    }

    public function issuedFree(): bool
    {
        return $this->is_free ?? ($this->pricing_policy !== 'legacy_commercial_snapshot'
            && MoneyCents::fromDecimalString((string) $this->customer_due_usd) === 0);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ProviderBillingEntry::class, 'provider_billing_entry_id');
    }

    public function classification(): BelongsTo
    {
        return $this->belongsTo(Classification::class);
    }
}
