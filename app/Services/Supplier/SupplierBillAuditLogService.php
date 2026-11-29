<?php

namespace App\Services\Supplier;

use App\Enums\SupplierBillAuditLogsActionEnum;
use App\Enums\SupplierBillStatusEnum;
use App\Models\Supplier\SupplierBill;
use App\Repositories\Interfaces\Supplier\SupplierBillAuditLogInterface;
use App\Repositories\Interfaces\Supplier\SupplierBillInterface;
use App\Services\BaseService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SupplierBillAuditLogService extends BaseService
{
    protected SupplierBillAuditLogInterface $auditLogRepository;

    public function __construct(
        SupplierBillInterface $billRepository,
        SupplierBillAuditLogInterface $auditLogRepository,
        protected BillingMailboxAssigner $mailboxes,
    ) {
        $this->setRepository($billRepository);

        $this->auditLogRepository = $auditLogRepository;
    }

    public function storeBill(array $data): SupplierBill
    {
        $billDate = isset($data['created_at'])
            ? Carbon::parse($data['created_at'])->toDateString()
            : now()->toDateString();

        $this->mailboxes->acquire($billDate);

        try {
            return DB::transaction(function () use ($data, $billDate) {
                if (blank($data['billing_account'] ?? null)) {
                    $data['billing_account'] = $this->mailboxes->nextMailbox($billDate);
                }

                /** @var SupplierBill $bill */
                $bill = $this->create($data);

                if (! empty($data['created_at'])) {
                    $bill->created_at = Carbon::parse($data['created_at']);
                    $bill->save();
                }

                $this->auditLogRepository->create([
                    'supplier_bill_id' => $bill->id,
                    'user_id'          => Auth::id(),
                    'old_real_total'   => null,
                    'new_real_total'   => $bill->real_total,
                    'action'           => SupplierBillAuditLogsActionEnum::UPDATE->value,
                    'reason'           => 'إنشاء الفاتورة وتوثيقها لأول مرة وتعيين حساب الفوترة تلقائياً',
                    'timestamp'        => now(),
                ]);

                return $bill;
            });
        } finally {
            $this->mailboxes->release($billDate);
        }
    }

    /**
     * @return array{billing_account:?string,count:int,remaining:int,capacity:int}
     */
    public function mailboxStatus(string $date): array
    {
        return $this->mailboxes->status($date);
    }

    public function updateBill(int $billId, array $data, ?string $reason = null): ?SupplierBill
    {
        return DB::transaction(function () use ($billId, $data, $reason) {
            /** @var SupplierBill|null $bill */
            $bill = $this->findById($billId);

            if (!$bill) {
                return null;
            }

            $oldTotal = $bill->real_total;
            $newTotal = $data['real_total'] ?? $oldTotal;

            $this->update($billId, $data);
            $bill->refresh();

            if ($oldTotal != $newTotal || $reason) {
                $this->auditLogRepository->create([
                    'supplier_bill_id' => $bill->id,
                    'user_id'          => Auth::id(),
                    'old_real_total'   => $oldTotal,
                    'new_real_total'   => $newTotal,
                    'action'           => SupplierBillAuditLogsActionEnum::UPDATE->value,
                    'reason'           => $reason ?? 'تعديل قيمة أو تفاصيل الفاتورة',
                    'timestamp'        => now(),
                ]);
            }

            return $bill;
        });
    }

    public function rollbackBill(int $billId, string $reason): ?SupplierBill
    {
        return DB::transaction(function () use ($billId, $reason) {
            /** @var SupplierBill|null $bill */
            $bill = $this->findById($billId);

            if (!$bill) {
                return null;
            }

            $oldTotal = $bill->real_total;

            $this->update($billId, [
                'status' => SupplierBillStatusEnum::PENDING->value,
            ]);
            $bill->refresh();

            $this->auditLogRepository->create([
                'supplier_bill_id' => $bill->id,
                'user_id'          => Auth::id(),
                'old_real_total'   => $oldTotal,
                'new_real_total'   => $bill->real_total,
                'action'           => SupplierBillAuditLogsActionEnum::ROLLBACK->value,
                'reason'           => $reason ?? 'إجراء تراجع عن اعتماد الفاتورة',
                'timestamp'        => now(),
            ]);

            return $bill;
        });
    }

    public function softDeleteBit(int $billId, ?string $reason = null): bool
    {
        return $this->softDeleteBill($billId, $reason);
    }

    public function softDeleteBill(int $billId, ?string $reason = null): bool
    {
        return DB::transaction(function () use ($billId, $reason) {
            /** @var SupplierBill|null $bill */
            $bill = $this->findById($billId);

            if (!$bill) {
                return false;
            }

            $this->auditLogRepository->create([
                'supplier_bill_id' => $bill->id,
                'user_id'          => Auth::id(),
                'old_real_total'   => $bill->real_total,
                'new_real_total'   => null,
                'action'           => SupplierBillAuditLogsActionEnum::SOFT_DELETE->value,
                'reason'           => $reason ?? 'إجراء حذف للفاتورة',
                'timestamp'        => now(),
            ]);

            return $this->deleteById($billId);
        });
    }

}
