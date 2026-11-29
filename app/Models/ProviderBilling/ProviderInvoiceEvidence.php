<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderInvoiceEvidence extends Model
{
    public const DISK = 'provider_invoices';

    protected $table = 'provider_invoice_evidence';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'evidence_date' => 'immutable_date',
            'uploaded_at' => 'immutable_datetime',
            'withdrawn_at' => 'immutable_datetime',
            'bytes' => 'integer',
            'billing_day' => 'integer',
        ];
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id')->withTrashed();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereNull('withdrawn_at');
    }

    public function isAvailable(): bool
    {
        return $this->withdrawn_at === null;
    }
}
