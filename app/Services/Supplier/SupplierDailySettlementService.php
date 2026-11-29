<?php

namespace App\Services\Supplier;

use App\Models\Supplier\SupplierBill;
use App\Models\Supplier\SupplierDailySettlement;
use App\Repositories\Interfaces\Supplier\SupplierDailySettlementInterface;
use App\Services\BaseService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SupplierDailySettlementService extends BaseService
{
    public function __construct(SupplierDailySettlementInterface $supplierDailySettlementInterface)
    {
        $this->setRepository($supplierDailySettlementInterface);
    }

    public function generateSettlement(array $data): SupplierDailySettlement
    {
        return DB::transaction(function () use ($data) {
            $supplierId = $data['supplier_id'];
            $settlementDate = $data['settlement_date'];

            $billsQuery = SupplierBill::where('supplier_id', $supplierId)
                ->whereDate('created_at', $settlementDate);

            $totalRealAmount = $billsQuery->sum('real_total');
            $recordsCount = $billsQuery->count();

            /** @var SupplierDailySettlement $settlement */
            $settlement = $this->repository->updateOrCreate(
                [
                    'supplier_id' => $supplierId,
                    'settlement_date' => $settlementDate,
                ],
                [
                    'total_real_amount' => $totalRealAmount,
                    'records_count' => $recordsCount,
                    'notes' => $data['notes'] ?? null,
                ]
            );

            return $settlement;
        });
    }

    public function markAsSettled(int $id): ?SupplierDailySettlement
    {
        return DB::transaction(function () use ($id) {
            /** @var SupplierDailySettlement|null $settlement */
            $settlement = $this->findById($id);

            if (!$settlement) {
                return null;
            }

            $settlement->update([
                'is_settled' => true,
                'settled_by_user_id' => Auth::id(),
                'settled_at' => now(),
            ]);

            return $settlement->fresh(['supplier', 'settledBy']);
        });
    }

    /**
     * @return list<SupplierDailySettlement>
     */
    public function settleDate(string $date): array
    {
        return DB::transaction(function () use ($date) {
            $rows = [];
            foreach ($this->supplierIdsForDate($date) as $supplierId) {
                $settlement = $this->generateSettlement([
                    'supplier_id' => $supplierId,
                    'settlement_date' => $date,
                ]);

                if (! $settlement->is_settled) {
                    $settlement = $this->markAsSettled($settlement->id) ?? $settlement;
                }

                $rows[] = $settlement;
            }

            return $rows;
        });
    }

    public function revertDate(string $date): int
    {
        return SupplierDailySettlement::query()
            ->whereDate('settlement_date', $date)
            ->where('is_settled', true)
            ->update(['is_settled' => false]);
    }

    public function ensureForDate(string $date): void
    {
        $supplierIds = $this->supplierIdsForDate($date);
        if ($supplierIds === []) {
            throw new RuntimeException('لا توجد فواتير في هذا اليوم');
        }

        foreach ($supplierIds as $supplierId) {
            $this->generateSettlement([
                'supplier_id' => $supplierId,
                'settlement_date' => $date,
            ]);
        }
    }

    /**
     * @return list<int>
     */
    private function supplierIdsForDate(string $date): array
    {
        return SupplierBill::query()
            ->whereDate('created_at', $date)
            ->distinct()
            ->pluck('supplier_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
