<?php

namespace App\Imports;

use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceStatus;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class InvoicesImport implements ToCollection, WithHeadingRow
{
    public function collection(Collection $rows)
    {
        $paidStatus = InvoiceStatus::where('name', 'paid')->first();

        if (!$paidStatus) {
            throw new Exception(__('invoice.paid_invoice_status_not_available'));
        }

        foreach ($rows as $row) {
            $code = $row['رمز_الأمين'] ?? $row['رمز الأمين'] ?? $row['alameen_code'] ?? null;

            $code = trim((string) $code);
            if ($code === '') {
                continue;
            }

            $invoice = Invoice::whereHas('deviceAccount', function ($q) use ($code) {
                $q->where('alameen_code', $code);
            })->whereNull('paid_at')->first();

            if ($invoice) {
                $invoice->update([
                    'invoice_status_id' => $paidStatus->id,
                    'paid_at' => now(),
                ]);
            }
        }
    }
}
