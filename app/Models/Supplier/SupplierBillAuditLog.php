<?php

namespace App\Models\Supplier;

use App\Enums\SupplierBillAuditLogsActionEnum;
use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierBillAuditLog extends Model
{
    protected $table = 'supplier_bill_audit_logs';

    protected $fillable = [
        'supplier_bill_id',
        'user_id',
        'old_real_total',
        'new_real_total',
        'reason',
        'action',
        'timestamp',
    ];

    protected function casts(): array
    {
        return [
            'old_real_total' => 'decimal:2',
            'new_real_total' => 'decimal:2',
            'timestamp'      => 'datetime',
            'action'         => SupplierBillAuditLogsActionEnum::class
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(SupplierBill::class, 'supplier_bill_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
