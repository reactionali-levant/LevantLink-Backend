<?php

namespace App\Exports;

use App\Services\Supplier\SupplierBillingLedgerService;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SupplierBillsLedgerExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(
        private readonly Builder $query,
        private readonly SupplierBillingLedgerService $ledger,
    ) {}

    public function query(): Builder
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'رقم الفاتورة',
            'المورد',
            'حساب ستارلينك',
            'حساب الفوترة',
            'المبلغ',
            'العملة',
            'نوع العملية',
            'تاريخ التسجيل',
            'ملاحظات',
        ];
    }

    public function map($bill): array
    {
        $row = $this->ledger->present($bill);

        return [
            $row['id'],
            $row['supplier_name'] ?: $row['supplier_id'],
            $row['starlink_acc_number'],
            $row['billing_account'],
            $row['real_total'],
            $row['starlink_currency'],
            $row['operation_label'],
            $row['created_at'],
            $row['notes'],
        ];
    }
}
