<?php

declare(strict_types=1);

namespace App\Services\ProviderBilling\Invoicing;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\ServiceTypeEnum;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Services\ProviderBilling\ProviderBillingAccountNumberResolver;
use App\Services\ProviderBilling\ProviderBillingLeventAccountResolver;
use App\Support\Billing\CustomerDueAmount;
use App\Support\Billing\InvoiceFingerprint;
use App\Support\Billing\InvoicePeriod;
use App\Support\Billing\InvoiceWorkbookName;
use App\Support\Billing\MoneyCents;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * The rows one invoice period is built from.
 *
 * ## The source is the ledger, never the account table
 *
 * `provider_billing_entries` is the financial population. Ten thousand devices
 * with no supplier payment in the period produce no invoice rows at all; seven
 * hundred payments produce seven hundred. `starlink_accounts` is consulted only
 * to PRESENT a row a payment already put there — which is why building from the
 * account side would invent invoices for devices nobody was charged for.
 *
 * ## Membership is `paid_on`, inclusive
 *
 * The day the SUPPLIER PAID, the same column the day cards and settlements use.
 * Not `recorded_at`, which is when an employee typed it in: a payment made on
 * the 15th and registered on the 20th is period A's row forever, and never
 * leaks into period B because it arrived late.
 *
 * ## The account is resolved, not read off the link
 *
 * Master data comes from `ProviderBillingLeventAccountResolver` — the same
 * primitive الرقم resolves through — so one row cannot answer two ways.
 *
 * This used to be `$entry->account`, and the difference is not academic. A
 * capture made before Data Entry created the account leaves the stored link
 * null FOREVER, which is the ordinary order of work here. Such a row printed a
 * resolved account number from the number resolver's ACC match while its
 * classification, entity, Ameen code and financial value all came back null —
 * so it went to غير_مصنف.xlsx despite having a known owner, and priced at 130
 * because the account's own financial value of 65 was never seen. The wrong
 * workbook is visible; the wrong price is not.
 *
 * ## Current master data, on purpose
 *
 * The account is read live. A device moved between classifications appears
 * under its new one, and there is no historical hierarchy snapshot anywhere in
 * this feature — the owner decided the current state wins.
 *
 * Free-ness is the one account fact that does not follow it for a row an
 * invoice already issued (owner, 2026-10-31): an issued invoice keeps its
 * historical amounts, and free status applies to billing periods not yet
 * issued, never retroactively. A row the latest revision of its period holds
 * keeps the bucket that revision issued it in; see `forPeriod()`.
 *
 * Whole-month rows use the saved subscription price on the customer invoice.
 * Issued rows retain their pricing snapshots, including legacy ratio inputs.
 */
final readonly class InvoicePopulation
{
    /**
     * The owner's word for a device that is not CHARGED FOR.
     *
     * Free text in `starlink_accounts.financial_status`, not an enum — this is
     * the one value the invoice cares about, so it is named here rather than a
     * vocabulary being invented for the column.
     *
     * It no longer means "not invoiced". The device is invoiced, at 0.00, in its
     * own workbook: see the class note.
     */
    private const FREE = 'مجاني';

    /** The policy stamped on a row priced by the supplier-ratio contract. */
    private const POLICY_SUPPLIER_RATIO = 'supplier_ratio_v1';

    private const POLICY_CUSTOMER_INVOICE = 'customer_invoice_v1';

    private const POLICY_FREE = 'free';

    public function __construct(
        private ProviderBillingAccountNumberResolver $numbers,
        private ProviderBillingLeventAccountResolver $accounts,
    ) {}

    /** @param array<int,array<string,mixed>> $issuedItems */
    public function forPeriod(InvoicePeriod $period, array $issuedItems = []): InvoicePopulationResult
    {
        $wholeMonth = $period->index === InvoicePeriod::INDEX_MONTH;

        $entries = ProviderBillingEntry::query()
            ->current()
            /*
             * whereDate on both ends, not whereBetween on raw values. The
             * column is DATE and Laravel writes a date-cast attribute through
             * getDateFormat(), so SQLite holds `2026-09-08 00:00:00` where
             * MySQL truncates — the comparison this module was already burned
             * by once. whereDate compiles to each driver's own day comparison.
             */
            ->whereDate('paid_on', '>=', $period->start->toDateString())
            ->whereDate('paid_on', '<=', $period->end->toDateString())
            ->orderBy('id')
            ->get();

        $numbers = $this->numbers->resolveMany($entries);
        $accounts = $this->accounts->resolveMany($entries, ['customer.classification', 'customerDevice']);

        $customerInvoices = $wholeMonth ? $this->customerInvoices($entries, $accounts, $issuedItems) : collect();
        $rows = [];
        $rejections = [];
        $usedInvoiceItems = [];

        foreach ($entries as $entry) {
            $account = $accounts[(int) $entry->id] ?? null;
            $issued = $issuedItems[(int) $entry->id] ?? null;

            /*
             * Free status applies to periods not yet issued, never
             * retroactively (owner, 2026-10-31). A row the latest revision
             * already issued keeps the bucket it was issued in, so marking a
             * device مجاني — or taking it out — moves neither the amount nor
             * the workbook of an invoice that went out, and mints no revision
             * by itself. A supplier correction or a classification move still
             * does, and that revision keeps the row in its issued bucket too.
             *
             * A row no revision issued yet — a new period, or a payment
             * captured after its period was invoiced — reads today's status:
             * nothing records the day a status changed, and none is assumed.
             *
             * Today's status is read from the RESOLVED account, so it applies
             * only when we know exactly which device the payment belongs to.
             * An entry that resolves to no account, or to more than one, is
             * never assumed free. An unresolved account blocks new whole-month pricing.
             */
            $isFree = is_array($issued) ? $issued['free'] : self::isFree($account?->financial_status);

            $classification = $account?->classificationRecord;
            $entity = $account?->entityRecord;

            $accountNumber = $numbers[(int) $entry->id]->number ?? null;
            $ameen = $account?->alameen_code;
            $financialAmount = $account?->financial_value_amount === null
                ? null
                : (string) $account->financial_value_amount;

            if ($wholeMonth) {
                $priced = $this->priceMonthRow($entry, $account, $issued, $isFree, $customerInvoices->get($account?->id, collect()));
                $invoiceItemId = $priced['invoiceItemId'] ?? null;
                if ($invoiceItemId !== null && isset($usedInvoiceItems[$invoiceItemId])) {
                    $priced = ['reason' => 'duplicate_customer_invoice_line'];
                }
                if (isset($priced['reason'])) {
                    $rejections[] = ['entryId' => (int) $entry->id, 'accountNumber' => $accountNumber, 'reason' => $priced['reason']];

                    continue;
                }
                if ($invoiceItemId !== null) {
                    $usedInvoiceItems[$invoiceItemId] = true;
                }

                $customerDue = $priced['due'];
                $billingFingerprint = $priced['billingFingerprint'];
                $supplierAmountMinor = $priced['a'] ?? null;
                $supplierBaselineMinor = $priced['b'] ?? null;
                $sellPriceMinor = $priced['s'] ?? null;
                $pricingPolicy = $priced['policy'];
            } else {
                $invoiceItemId = null;
                $supplierAmountMinor = null;
                $supplierBaselineMinor = null;
                $sellPriceMinor = null;
                $pricingPolicy = $issued['pricing_policy'] ?? null;
                $amountUsd = (string) $entry->amount_usd;
                $customerDue = $pricingPolicy === 'legacy_commercial_snapshot'
                    ? CustomerDueAmount::fromFrozenInvoiceItem($issued['customer_due_usd'])
                    : CustomerDueAmount::forEntry($amountUsd, $financialAmount, $isFree);
                $billingFingerprint = $pricingPolicy === 'legacy_commercial_snapshot'
                    ? $issued['billing_fingerprint']
                    : InvoiceFingerprint::billing(
                        amountUsd: $amountUsd,
                        billingPeriodMonth: $entry->billing_period_month,
                        paidOn: $entry->paid_on?->toDateString(),
                        repricedCents: CustomerDueAmount::repricedCents($amountUsd, $financialAmount),
                    );
            }

            $rows[] = new InvoiceRow(
                entry: $entry,
                classificationId: $classification?->id,
                classificationName: $classification?->name,
                entityId: $entity?->id,
                entityName: $entity?->name,
                ameenCode: $ameen,
                accountNumber: $accountNumber,
                customerDue: $customerDue,
                isFree: $isFree,
                billingFingerprint: $billingFingerprint,
                /*
                 * The DERIVED free bucket is hashed, never the raw status.
                 *
                 * Free-ness used to need no hash at all: a free device simply
                 * left the population, so `InvoiceDiff` reported it as REMOVED
                 * and a revision followed from membership alone. Now that the
                 * row stays, that mechanism is gone and the fact has to reach a
                 * fingerprint — the due changes to and from 0.00 and the row
                 * moves between two workbooks, and neither may happen silently.
                 * For an issued row the bucket is the one it was issued in, so
                 * the hash it stored still matches and nothing moves at all.
                 *
                 * `InvoiceFingerprint::masterData()` appends its marker only
                 * when this is true, so a non-free row's hash is byte-identical
                 * to the one already stored against every historical batch.
                 * That is what keeps this feature from reporting the entire
                 * invoiced estate as changed the first time it runs.
                 */
                masterDataFingerprint: InvoiceFingerprint::masterData(
                    classificationId: $classification?->id,
                    classificationName: $classification?->name,
                    entityId: $entity?->id,
                    entityName: $entity?->name,
                    ameenCode: $ameen,
                    accountNumber: $accountNumber,
                    accSnapshot: $entry->acc_snapshot,
                    financialValueAmount: $financialAmount,
                    free: $isFree,
                ),
                customerInvoiceItemId: $invoiceItemId,
                supplierAmountMinor: $supplierAmountMinor,
                supplierBaselineMinor: $supplierBaselineMinor,
                sellPriceMinor: $sellPriceMinor,
                pricingPolicy: $pricingPolicy,
            );
        }

        /*
         * Counted from the rows through the SAME function the archive groups
         * by, rather than tallied in the loop above from `$classification`
         * alone.
         *
         * The count means "rows in غير_مصنف.xlsx", and a free device with no
         * classification is not one of them — it is in مجاني.xlsx. Re-deriving
         * the condition here is how the number and the file quietly stop
         * agreeing; asking the row where it went cannot.
         */
        $unclassified = 0;
        foreach ($rows as $row) {
            if ($row->workbookBucket() === InvoiceWorkbookName::UNCLASSIFIED) {
                $unclassified++;
            }
        }

        return new InvoicePopulationResult(
            rows: $rows,
            unclassifiedCount: $unclassified,
            rejections: $rejections,
        );
    }

    private function customerInvoices(Collection $entries, array $accounts, array $issuedItems): Collection
    {
        $accountIds = [];
        $months = [];
        foreach ($entries as $entry) {
            $account = $accounts[(int) $entry->id] ?? null;
            if ($account !== null && ! isset($issuedItems[(int) $entry->id])
                && ! self::isFree($account->financial_status) && $entry->billing_period_month !== null) {
                $accountIds[(int) $account->id] = true;
                $months[$entry->billing_period_month] = true;
            }
        }
        if ($accountIds === []) {
            return collect();
        }

        $monthKeys = array_keys($months);
        $first = CarbonImmutable::parse(min($monthKeys) . '-01');
        $last = CarbonImmutable::parse(max($monthKeys) . '-01')->addMonth();

        return Invoice::query()
            ->whereIntegerInRaw('device_account_id', array_keys($accountIds))
            ->where('invoice_type_id', InvoiceTypeEnum::MONTHLY_INVOICE->id())
            ->where('invoice_status_id', '!=', InvoiceStatusEnum::CANCELLED->id())
            ->where('due_at', '>=', $first->toDateString())
            ->where('due_at', '<', $last->toDateString())
            ->with(['items' => fn ($items) => $items->whereHas('service', fn ($services) => $services
                ->withTrashed()->where('type', ServiceTypeEnum::SUBSCRIPTION->value))])
            ->get()
            ->groupBy('device_account_id');
    }

    private function priceMonthRow(ProviderBillingEntry $entry, ?DeviceAccount $account, ?array $issued, bool $isFree, Collection $invoices): array
    {
        $amountUsd = (string) $entry->amount_usd;
        $month = $entry->billing_period_month;
        $paidOn = $entry->paid_on?->toDateString();
        $invoiceItemId = $issued['customer_invoice_item_id'] ?? null;
        $policy = $issued['pricing_policy'] ?? null;

        if ($policy === self::POLICY_SUPPLIER_RATIO) {
            return $this->replaySupplierRatio($issued, $amountUsd, $month, $paidOn);
        }

        if ($isFree || ($issued !== null && $policy !== self::POLICY_CUSTOMER_INVOICE)) {
            return [
                'due' => CustomerDueAmount::fromFrozenInvoiceItem($issued['customer_due_usd'] ?? '0.00'),
                'billingFingerprint' => InvoiceFingerprint::billing($amountUsd, $month, $paidOn, null),
                'policy' => $policy ?? self::POLICY_FREE,
            ];
        }

        if ($issued !== null) {
            $due = $issued['customer_due_usd'];
        } else {
            if ($account === null || $month === null) {
                return ['reason' => $account === null ? 'customer_invoice_account_missing' : 'customer_invoice_cycle_missing'];
            }

            $matches = $invoices->filter(fn (Invoice $invoice): bool => $invoice->due_at?->format('Y-m') === $month);
            if ($matches->count() > 1 && $entry->billing_due_date !== null) {
                $exact = $matches->filter(fn (Invoice $invoice): bool => $invoice->due_at?->toDateString() === $entry->billing_due_date->toDateString());
                if ($exact->count() === 1) {
                    $matches = $exact;
                }
            }
            if ($matches->count() !== 1) {
                return ['reason' => $matches->isEmpty() ? 'customer_invoice_missing' : 'customer_invoice_ambiguous'];
            }

            $items = $matches->first()->items;
            if ($items->count() !== 1) {
                return ['reason' => $items->isEmpty() ? 'subscription_invoice_line_missing' : 'subscription_invoice_line_ambiguous'];
            }

            $item = $items->first();
            $invoiceItemId = (int) $item->id;
            $due = (string) $item->price;
        }

        $cents = MoneyCents::fromDecimalString($due);
        if ($cents < 0) {
            return ['reason' => 'subscription_invoice_price_negative'];
        }

        return [
            'due' => CustomerDueAmount::fromFrozenInvoiceItem($due),
            'billingFingerprint' => InvoiceFingerprint::customerInvoiceBilling($amountUsd, $month, $paidOn, $invoiceItemId, $cents),
            'invoiceItemId' => $invoiceItemId,
            's' => $cents,
            'policy' => self::POLICY_CUSTOMER_INVOICE,
        ];
    }

    private function replaySupplierRatio(array $issued, string $amountUsd, ?string $month, ?string $paidOn): array
    {
        $a = MoneyCents::fromDecimalString($amountUsd);
        $b = (int) $issued['supplier_baseline_minor'];
        $s = (int) $issued['sell_price_minor'];
        if ($a < 0 || $a > CustomerDueAmount::MAX_RATIO_MINOR) {
            return ['reason' => $a < 0 ? 'negative_supplier_amount' : 'amount_exceeds_safe_bound'];
        }

        return [
            'due' => $a === $issued['supplier_amount_minor']
                ? CustomerDueAmount::fromFrozenInvoiceItem($issued['customer_due_usd'])
                : CustomerDueAmount::forSupplierRatio($a, $b, $s, false),
            'billingFingerprint' => InvoiceFingerprint::supplierRatioBilling($amountUsd, $month, $paidOn, $b, $s, self::POLICY_SUPPLIER_RATIO),
            'a' => $a,
            'b' => $b,
            's' => $s,
            'policy' => self::POLICY_SUPPLIER_RATIO,
        ];
    }

    /**
     * Is this account's financial status the owner's word for "free"?
     *
     * The answer decides three things that must agree — the price (0.00), the
     * workbook (مجاني.xlsx) and the master-data fingerprint — and it decides
     * none of them here. It is asked once per entry and carried on the row.
     *
     * Whitespace only. The invisible characters a spreadsheet leaves behind —
     * NBSP, the bidi marks, a stray BOM — are the reason a value that looks
     * exactly like `مجاني` can fail a plain `===`, so they are stripped and
     * internal runs collapsed. Nothing else: no synonym list, no prefix match,
     * no stemming. There is no canonical normaliser for this column in the
     * repository, and inventing fuzzy matching for a field that decides whether
     * a device is billed would mean guessing which words the owner considers
     * free. `مجانا` and `free` are deliberately not this.
     *
     * Public so a screen that changes a financial status says what billing
     * will do with exactly the rule billing uses (`AccountBulkEditService`'s
     * preview), rather than a copy that drifts from it.
     */
    public static function isFree(?string $financialStatus): bool
    {
        if ($financialStatus === null) {
            return false;
        }

        $value = preg_replace('/^[\s\x{00A0}\x{200E}\x{200F}\x{FEFF}]+|[\s\x{00A0}\x{200E}\x{200F}\x{FEFF}]+$/u', '', $financialStatus);
        if (! is_string($value) || $value === '') {
            return false;
        }

        $value = preg_replace('/[\s\x{00A0}]+/u', ' ', $value);

        return is_string($value) && $value === self::FREE;
    }

    /**
     * Current entries carrying no payment day, across the whole ledger.
     *
     * Deliberately NOT scoped to the month being invoiced. `billing_month` is
     * `Y-m` of `paid_on` BY CONSTRUCTION, so a row with no `paid_on` carries a
     * month that did not come from a payment date at all — it is legacy filing
     * metadata that the 2026-09-08 refile left untouched rather than guess at.
     * Counting by it would answer "how many September rows have no day" using a
     * value that is not evidence about September.
     *
     * So the warning is what it honestly is: entries sitting outside every
     * official period, which is a data-quality fact and not a property of
     * period A or period B. It is computed live and stored on no batch.
     *
     * Named `global` in full so no later reader mistakes it for period
     * membership — it is deliberately not scoped to the period, the month, or
     * anything else, and a bare `undatedCount()` beside a period invites
     * exactly that misreading.
     */
    public function globalUndatedCount(): int
    {
        return ProviderBillingEntry::query()
            ->current()
            ->whereNull('paid_on')
            ->count();
    }
}
