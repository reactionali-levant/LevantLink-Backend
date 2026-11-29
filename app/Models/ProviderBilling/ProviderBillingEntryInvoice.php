<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderBillingEntryInvoice extends Model
{
    protected $table = 'provider_billing_entry_invoices';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'invoice_created_at' => 'datetime',
            'invoice_due_at' => 'date',
            'invoice_total_amount' => 'decimal:2',
        ];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ProviderBillingEntry::class, 'provider_billing_entry_id');
    }
}
