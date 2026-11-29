<?php

namespace App\Models\Supplier;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierBillAttachment extends Model
{
    protected $table = 'supplier_bill_attachments';

    protected $fillable = [
        'daily_settlement_id',
        'supplier_bill_id',
        'file_path',
        'uploaded_by',
    ];

    public function dailySettlement(): BelongsTo
    {
        return $this->belongsTo(SupplierDailySettlement::class, 'daily_settlement_id')->withTrashed();
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SupplierBill::class, 'supplier_bill_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by')->withTrashed();
    }
}