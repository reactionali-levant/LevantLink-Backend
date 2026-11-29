<?php

namespace App\Exports;

use App\Models\Billing\Transaction;
use App\Enums\TransactionTypeEnum;
use App\Enums\TransactionStatusEnum;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransactionsExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        return Transaction::query()
            ->with([
                'customer',
                'paymentWay',
                'invoice',
                'classification',
            ])
            ->filter($this->filters);
    }

    public function headings(): array
    {
        return [
            'الرقم التعريفي (ID)',
            'رقم الفاتورة (Invoice ID)',
            'الزبون (Customer)',
            'التصنيف (Classification)',
            'طريقة الدفع (Payment Way)',
            'المبلغ (Amount)',
            'النوع (Type)',
            'الحالة (Status)',
            'ملاحظة (Note)',
            'سبب الإلغاء (Cancel Note)',
            'تاريخ الإنشاء (Created At)',
        ];
    }

    public function map($transaction): array
    {
        $typeLabel = '';
        if ($transaction->type instanceof TransactionTypeEnum) {
            $typeLabel = $transaction->type->label();
        } elseif (is_string($transaction->type)) {
            $typeLabel = TransactionTypeEnum::tryFrom($transaction->type)?->label() ?? $transaction->type;
        }

        $statusLabel = '';
        if ($transaction->status instanceof TransactionStatusEnum) {
            $statusLabel = $transaction->status->label();
        } elseif (is_string($transaction->status)) {
            $statusLabel = TransactionStatusEnum::tryFrom($transaction->status)?->label() ?? $transaction->status;
        }

        $paymentWayName = $transaction->paymentWay?->name ?? '';

        return [
            $transaction->id,
            $transaction->invoice_id ?? '',
            $transaction->customer?->full_name ?? '',
            $transaction->classification?->name ?? '',
            $paymentWayName,
            (float) ($transaction->amount ?? 0),
            $typeLabel,
            $statusLabel,
            $transaction->note ?? '',
            $transaction->cancel_note ?? '',
            $transaction->created_at ? $transaction->created_at->format('Y-m-d H:i:s') : '',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
