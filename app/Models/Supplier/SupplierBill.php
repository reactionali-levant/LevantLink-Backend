<?php

namespace App\Models\Supplier;

use App\Enums\BillingCycleEnum;
use App\Enums\OperationTypeEnum;
use App\Enums\SupplierBillStatusEnum;
use App\Models\Device\DeviceAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class SupplierBill extends Model
{
    use SoftDeletes;

    protected $table = 'supplier_bills';
    protected $fillable = [
        'supplier_id',
        'starlink_acc_number',
        'billing_account',
        'real_total',
        'starlink_currency',
        'billing_cycle',
        'operation_type',
        'notes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'real_total'     => 'decimal:2',
            'status'         => SupplierBillStatusEnum::class,
            'billing_cycle'  => BillingCycleEnum::class,
            'operation_type' => OperationTypeEnum::class,
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function deviceAccount(): BelongsTo
    {
        return $this->belongsTo(DeviceAccount::class, 'starlink_acc_number', 'acc_number')->withTrashed();
    }
}
