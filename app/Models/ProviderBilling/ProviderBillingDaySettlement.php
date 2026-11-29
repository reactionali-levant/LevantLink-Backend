<?php

declare(strict_types=1);

namespace App\Models\ProviderBilling;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ProviderBillingDaySettlement extends Model
{
    protected $table = 'provider_billing_day_settlements';

    /** @var list<string> */
    protected $fillable = [];

    protected function casts(): array
    {
        return [
            'paid_on' => 'immutable_date',
            'paid_at' => 'immutable_datetime',
            'reverted_at' => 'immutable_datetime',
        ];
    }

    public function isPaid(): bool
    {
        return $this->reverted_at === null;
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by_user_id')->withTrashed();
    }

    public function revertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reverted_by_user_id')->withTrashed();
    }
}
