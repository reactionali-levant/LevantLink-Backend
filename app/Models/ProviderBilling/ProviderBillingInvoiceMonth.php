<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ProviderBillingInvoiceMonth extends Model
{
    protected $table = 'provider_billing_invoice_months';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'split_day' => 'integer',
        ];
    }

    public function pinnedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pinned_by_user_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(ProviderBillingInvoiceBatch::class, 'invoice_month_id');
    }
}
