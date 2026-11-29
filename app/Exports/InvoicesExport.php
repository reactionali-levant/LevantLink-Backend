<?php

namespace App\Exports;

use App\Enums\InvoiceTypeEnum;
use App\Enums\InvoiceDiscountTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Models\Invoice\Invoice;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InvoicesExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        return Invoice::query()
            ->with([
                'customer',
                'classification',
                'paidBy',
                'type',
                'status',
                'order.warehouse'
            ])
            ->filter($this->filters);
    }

    public function headings(): array
    {
        return [
            'رقم الفاتورة (Invoice ID)',
            'اسم الزبون (Customer Name)',
            'نوع الفاتورة (Type)',
            'حالة الفاتورة (Status)',
            'اسم المستودع (Warehouse)',
            'اسم التصنيف (Classification)',
            'المبلغ الإجمالي (Total)',
            'المبلغ الفعلي (Real Total)',
            'نوع الخصم (Discount Type)',
            'الخصم (Discount)',
            'مستحق في (Due date)',
            'تم الدفع بواسطة (Paid By)',
            'تاريخ الدفع (Paid At)',
            'ملاحظة الفاتورة (Note)',
        ];
    }

    public function map($invoice): array
    {
        $isOrderInvoice = $invoice->invoice_type_id == InvoiceTypeEnum::ORDER_INVOICE->id();
        $warehouseName = ($isOrderInvoice && $invoice->order && $invoice->order->warehouse)
            ? $invoice->order->warehouse->name
            : '-';

        $classificationName = $invoice->classification?->translatedName
            ?? (is_array($invoice->classification?->name)
                ? ($invoice->classification->name[app()->getLocale()] ?? $invoice->classification->name['ar'] ?? '')
                : $invoice->classification?->name)
            ?? '-';

        $discountTypeLabel = '';
        if ($invoice->discount_type) {
            $discountTypeLabel = is_object($invoice->discount_type)
                ? $invoice->discount_type->label()
                : (InvoiceDiscountTypeEnum::tryFrom($invoice->discount_type)?->label() ?? $invoice->discount_type);
        }

        $typeName = $invoice->type?->name ?? $invoice->type?->slug;
        $typeLabel = InvoiceTypeEnum::getLabelByName($typeName);
        if ($typeLabel === '-' || $typeLabel === $typeName) {
            $typeEnum = collect(InvoiceTypeEnum::cases())->firstWhere(fn($e) => $e->id() == $invoice->invoice_type_id);
            $typeLabel = $typeEnum ? $typeEnum->label() : ($typeName ?? '');
        }

        $statusName = $invoice->status?->name ?? $invoice->status?->slug;
        $statusLabel = InvoiceStatusEnum::getLabelByName($statusName);
        if ($statusLabel === '-' || $statusLabel === $statusName) {
            $statusEnum = collect(InvoiceStatusEnum::cases())->firstWhere(fn($e) => $e->id() == $invoice->invoice_status_id);
            $statusLabel = $statusEnum ? $statusEnum->label() : ($statusName ?? '');
        }

        return [
            $invoice->id,
            $invoice->customer?->full_name ?? '-',
            $typeLabel,
            $statusLabel,
            $warehouseName,
            $classificationName,
            (float) ($invoice->total ?? 0),
            (float) ($invoice->real_total ?? 0),
            $discountTypeLabel,
            (float) ($invoice->discount ?? 0),
            $invoice->due_at ? $invoice->due_at->format('Y-m-d H:i:s') : '',
            $invoice->paidBy?->name ?? '-',
            $invoice->paid_at ? $invoice->paid_at->format('Y-m-d H:i:s') : '-',
            $invoice->note,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
