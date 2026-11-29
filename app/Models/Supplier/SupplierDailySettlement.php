<?php

namespace App\Models\Supplier;

use App\Models\User\User;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupplierDailySettlement extends Model
{
    use SoftDeletes;

    protected $table = 'supplier_daily_settlements';

    protected $fillable = [
        'supplier_id',
        'settlement_date',
        'total_real_amount',
        'records_count',
        'is_settled',
        'settled_by_user_id',
        'settled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'settlement_date'   => 'date',
            'total_real_amount' => 'decimal:2',
            'is_settled'        => 'boolean',
            'settled_at'        => 'datetime',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function settledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'settled_by_user_id')->withTrashed();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(SupplierBillAttachment::class, 'daily_settlement_id');
    }
}
