<?php

namespace App\Services\Invoice;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GroupClassificationInvoicesService
{
    public function refreshServicePrice(int $parentId, int $serviceId): void
    {
        $parent = Invoice::query()->lockForUpdate()->findOrFail($parentId);
        if (! in_array((int) $parent->invoice_status_id, $this->unpaidStatusIds(), true)) {
            throw ValidationException::withMessages([
                'update_pending_invoices' => 'A pending invoice belongs to a paid or cancelled grouped invoice.',
            ]);
        }

        $children = $parent->groupedInvoices()->sharedLock()
            ->with(['items' => fn ($items) => $items->sharedLock()])->get();
        $parent->items()->where('service_id', $serviceId)->delete();
        $parent->items()->createMany(array_values(array_filter(
            $this->groupedItems($children),
            fn (array $item) => (int) $item['service_id'] === $serviceId,
        )));
        $parent->total = $parent->totalAfterDiscount((float) $children->sum('total'));
        $parent->saveQuietly();
    }

    public function handle(CarbonInterface $month): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $created = 0;
        $linked = 0;
        $skipped = 0;

        Classification::query()
            ->whereNull('parent_id')
            ->orderBy('id')
            ->get()
            ->each(function (Classification $classification) use ($monthStart, $monthEnd, &$created, &$linked, &$skipped) {
                $result = DB::transaction(function () use ($classification, $monthStart, $monthEnd) {
                    return $this->groupForClassification($classification, $monthStart, $monthEnd);
                });

                if ($result === null) {
                    $skipped++;

                    return;
                }

                $created++;
                $linked += $result;
            });

        return [
            'created' => $created,
            'linked'  => $linked,
            'skipped' => $skipped,
        ];
    }

    private function groupForClassification(
        Classification $classification,
        CarbonInterface $monthStart,
        CarbonInterface $monthEnd,
    ): ?int {
        $invoices = $this->sourceInvoices($classification, $monthStart, $monthEnd);

        if ($invoices->isEmpty()) {
            return null;
        }

        $groupedInvoice = Invoice::create([
            'customer_id'       => null,
            'classification_id' => $classification->id,
            'parent_id'         => null,
            'invoice_type_id'   => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
            'real_total'        => (float) $invoices->sum('real_total'),
            'total'             => (float) $invoices->sum('total'),
            'discount_type'     => null,
            'discount'          => 0,
            'due_at'            => $monthEnd->toDateString(),
            'note'              => 'Grouped unpaid invoices for ' . $monthStart->format('Y-m'),
        ]);

        foreach ($this->groupedItems($invoices) as $item) {
            $groupedInvoice->items()->create($item);
        }

        Invoice::query()
            ->whereIn('id', $invoices->pluck('id'))
            ->update(['parent_id' => $groupedInvoice->id]);

        return $invoices->count();
    }

    private function sourceInvoices(
        Classification $classification,
        CarbonInterface $monthStart,
        CarbonInterface $monthEnd,
    ): Collection {
        $customerIds = Customer::query()
            ->whereIn('classification_id', $classification->descendantAndSelfIds())
            ->pluck('id');

        if ($customerIds->isEmpty()) {
            return collect();
        }

        return Invoice::query()
            ->with(['items' => fn ($items) => $items->sharedLock()])
            ->whereIn('customer_id', $customerIds)
            ->whereNotNull('customer_id')
            ->whereNull('parent_id')
            ->where('total', '!=', 0)
            ->whereDate('due_at', '>=', $monthStart->toDateString())
            ->whereDate('due_at', '<=', $monthEnd->toDateString())
            ->whereIn('invoice_status_id', $this->unpaidStatusIds())
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    private function groupedItems(Collection $invoices): array
    {
        $groups = [];

        foreach ($invoices as $invoice) {
            foreach ($invoice->items as $item) {
                if ($item->service_id) {
                    $key = 'service:' . $item->service_id . ':' . $this->priceKey($item->price);
                    $groups[$key] ??= [
                        'service_id'      => $item->service_id,
                        'device_model_id' => null,
                        'quantity'        => 0,
                        'price'           => (float) $item->price,
                        'note'            => 'for subscription ' . $item->service_id,
                    ];
                } elseif ($item->device_model_id) {
                    $key = 'device:' . $item->device_model_id . ':' . $this->priceKey($item->price);
                    $groups[$key] ??= [
                        'service_id'      => null,
                        'device_model_id' => $item->device_model_id,
                        'quantity'        => 0,
                        'price'           => (float) $item->price,
                        'note'            => 'for device model ' . $item->device_model_id,
                    ];
                } else {
                    continue;
                }

                $groups[$key]['quantity'] += (int) $item->quantity;
            }
        }

        return array_values(array_filter(
            $groups,
            fn (array $item) => $item['quantity'] > 0
        ));
    }

    private function unpaidStatusIds(): array
    {
        return [
            InvoiceStatusEnum::PENDING->id(),
            InvoiceStatusEnum::DUE->id(),
            InvoiceStatusEnum::OVERDUE->id(),
        ];
    }

    private function priceKey(mixed $price): string
    {
        return number_format((float) $price, 2, '.', '');
    }
}
