<?php

namespace App\Services\Supplier;

use App\Models\Supplier\SupplierBill;
use App\Models\Supplier\SupplierBillAttachment;
use App\Models\Supplier\SupplierDailySettlement;
use App\Support\BillingAccountKey;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SupplierBillingLedgerService
{
    /**
     * @param  array<string,mixed>  $filters
     */
    public function summary(array $filters): array
    {
        $bills = $this->filteredQuery($filters)->get(['id', 'real_total', 'created_at']);
        $days = [];
        $totalCents = 0;

        foreach ($bills as $bill) {
            $date = $bill->created_at?->toDateString() ?? '';
            if ($date === '') {
                continue;
            }
            $cents = $this->cents($bill->real_total);
            $days[$date]['count'] = ($days[$date]['count'] ?? 0) + 1;
            $days[$date]['cents'] = ($days[$date]['cents'] ?? 0) + $cents;
            $totalCents += $cents;
        }

        ksort($days);
        $dayRows = [];
        foreach ($days as $date => $row) {
            $dayRows[] = [
                'date' => $date,
                'entry_count' => $row['count'],
                'total' => $this->decimal($row['cents']),
            ];
        }

        return [
            'month' => $this->month($filters),
            'entry_count' => $bills->count(),
            'total' => $this->decimal($totalCents),
            'days' => $dayRows,
        ];
    }

    public function daily(string $date): array
    {
        $bills = SupplierBill::query()
            ->whereDate('created_at', $date)
            ->get(['real_total', 'billing_account', 'supplier_id']);

        $byAmount = [];
        $byMailbox = [];
        $totalCents = 0;
        $supplierIds = [];

        foreach ($bills as $bill) {
            $cents = $this->cents($bill->real_total);
            $byAmount[$cents] = ($byAmount[$cents] ?? 0) + 1;

            $key = BillingAccountKey::tryParse($bill->billing_account);
            $mailbox = $key?->value ?? ($bill->billing_account ?: '-');
            $byMailbox[$mailbox][$cents] = ($byMailbox[$mailbox][$cents] ?? 0) + 1;

            $totalCents += $cents;
            $supplierIds[$bill->supplier_id] = true;
        }

        $entryCount = $bills->count();

        return [
            'date' => $date,
            'entry_count' => $entryCount,
            'grand_total' => $this->decimal($totalCents),
            'amounts' => $this->amountRows($byAmount, $entryCount),
            'billing_accounts' => $this->mailboxRows($byMailbox),
            'settled' => $this->isSettled($date, array_keys($supplierIds)),
            'evidence' => $this->evidence($date),
        ];
    }

    /**
     * @param  array<string,mixed>  $filters
     */
    public function bucket(string $date, string $billingAccount, string $amount): array
    {
        $bills = $this->filteredQuery([
            'month' => Carbon::parse($date)->format('Y-m'),
            'date' => $date,
            'billing_account' => $billingAccount,
            'amount' => $amount,
        ])->get();

        return [
            'date' => $date,
            'billing_account' => BillingAccountKey::tryParse($billingAccount)?->value ?? $billingAccount,
            'amount' => $this->decimal($this->cents($amount)),
            'entry_count' => $bills->count(),
            'bills' => $bills->map(fn (SupplierBill $bill) => $this->present($bill))->values()->all(),
        ];
    }

    /**
     * @param  array<string,mixed>  $filters
     */
    public function filteredQuery(array $filters): Builder
    {
        $month = $this->month($filters);
        [$year, $monthNumber] = array_map('intval', explode('-', $month));

        $query = SupplierBill::query()
            ->with(['supplier.user'])
            ->whereYear('created_at', $year)
            ->whereMonth('created_at', $monthNumber);

        if (! empty($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }

        if (! empty($filters['billing_account'])) {
            $key = BillingAccountKey::tryParse((string) $filters['billing_account']);
            if ($key) {
                $query->whereIn('billing_account', $key->spellings());
            } else {
                $query->where('billing_account', $filters['billing_account']);
            }
        }

        if (isset($filters['amount']) && $filters['amount'] !== '') {
            $query->where('real_total', $this->decimal($this->cents($filters['amount'])));
        }

        if (! empty($filters['operation_type'])) {
            $query->where('operation_type', $filters['operation_type']);
        }

        if (! empty($filters['search'])) {
            $search = str_replace(['%', '_'], ['\\%', '\\_'], (string) $filters['search']);
            $query->where('starlink_acc_number', 'like', '%'.$search.'%');
        }

        return $query->orderByDesc('id');
    }

    public function present(SupplierBill $bill): array
    {
        $operation = $bill->operation_type;
        $mailbox = BillingAccountKey::tryParse($bill->billing_account);

        return [
            'id' => $bill->id,
            'supplier_id' => $bill->supplier_id,
            'supplier_name' => $bill->supplier?->user?->name,
            'starlink_acc_number' => $bill->starlink_acc_number,
            'billing_account' => $mailbox?->value ?? $bill->billing_account,
            'real_total' => $this->decimal($this->cents($bill->real_total)),
            'starlink_currency' => $bill->starlink_currency,
            'operation_type' => is_object($operation) ? $operation->value : $operation,
            'operation_label' => is_object($operation) && method_exists($operation, 'label')
                ? $operation->label()
                : $operation,
            'notes' => $bill->notes,
            'created_at' => $bill->created_at?->format('Y-m-d H:i'),
        ];
    }

    /**
     * @param  array<int,int>  $byAmount
     * @return list<array{amount:string,count:int,subtotal:string,is_rare:bool}>
     */
    private function amountRows(array $byAmount, int $entryCount): array
    {
        arsort($byAmount);
        $rows = [];
        foreach ($byAmount as $cents => $count) {
            $rows[] = [
                'amount' => $this->decimal($cents),
                'count' => $count,
                'subtotal' => $this->decimal($cents * $count),
                'is_rare' => $entryCount >= 10 && $count <= 2,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string,array<int,int>>  $byMailbox
     * @return list<array{billing_account:string,entry_count:int,subtotal:string,amounts:list<array{amount:string,count:int,subtotal:string}>}>
     */
    private function mailboxRows(array $byMailbox): array
    {
        ksort($byMailbox);
        $rows = [];
        foreach ($byMailbox as $mailbox => $amounts) {
            arsort($amounts);
            $amountRows = [];
            $centsTotal = 0;
            $count = 0;
            foreach ($amounts as $cents => $amountCount) {
                $amountRows[] = [
                    'amount' => $this->decimal($cents),
                    'count' => $amountCount,
                    'subtotal' => $this->decimal($cents * $amountCount),
                ];
                $centsTotal += $cents * $amountCount;
                $count += $amountCount;
            }
            $rows[] = [
                'billing_account' => $mailbox,
                'entry_count' => $count,
                'subtotal' => $this->decimal($centsTotal),
                'amounts' => $amountRows,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<int|string>  $supplierIds
     */
    private function isSettled(string $date, array $supplierIds): bool
    {
        if ($supplierIds === []) {
            return false;
        }

        $settled = SupplierDailySettlement::query()
            ->whereDate('settlement_date', $date)
            ->where('is_settled', true)
            ->whereIn('supplier_id', $supplierIds)
            ->pluck('supplier_id')
            ->unique()
            ->count();

        return $settled === count($supplierIds);
    }

    private function evidence(string $date): array
    {
        return SupplierBillAttachment::query()
            ->whereHas('dailySettlement', fn (Builder $query) => $query->whereDate('settlement_date', $date))
            ->with('uploader')
            ->orderByDesc('id')
            ->get()
            ->unique('file_path')
            ->map(fn (SupplierBillAttachment $attachment) => [
                'id' => $attachment->id,
                'file_url' => $attachment->file_path ? asset('storage/'.$attachment->file_path) : null,
                'file_path' => $attachment->file_path,
                'uploaded_by' => $attachment->uploader?->name,
                'created_at' => $attachment->created_at?->format('Y-m-d H:i'),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string,mixed>  $filters
     */
    private function month(array $filters): string
    {
        $month = (string) ($filters['month'] ?? now()->format('Y-m'));
        if (preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            throw new InvalidArgumentException('الشهر غير صالح');
        }

        return $month;
    }

    private function cents(mixed $amount): int
    {
        $raw = trim((string) $amount);
        if (preg_match('/^-?\d+(\.\d+)?$/', $raw) !== 1) {
            throw new InvalidArgumentException('المبلغ غير صالح');
        }

        $negative = str_starts_with($raw, '-');
        $raw = ltrim($raw, '-');
        [$whole, $fraction] = array_pad(explode('.', $raw, 2), 2, '');
        $fraction = substr(str_pad($fraction, 2, '0'), 0, 2);

        $cents = ((int) $whole * 100) + (int) $fraction;

        return $negative ? -$cents : $cents;
    }

    private function decimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
