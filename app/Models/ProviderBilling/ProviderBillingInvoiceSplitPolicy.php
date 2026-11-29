<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderBillingInvoiceSplitPolicy extends Model
{
    public const DEFAULT_SPLIT_DAY = 15;

    protected $table = 'provider_billing_invoice_split_policies';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'split_day' => 'integer',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
