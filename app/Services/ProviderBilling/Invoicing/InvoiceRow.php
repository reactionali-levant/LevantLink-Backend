<?php

declare(strict_types=1);

namespace App\Services\ProviderBilling\Invoicing;

use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Support\Billing\CustomerDueAmount;
use App\Support\Billing\InvoiceWorkbookName;

/**
 * One invoice line: a supplier payment, priced, with the account facts it is
 * presented under.
 *
 * The entry is the FACT — it is why the row exists. Everything else is resolved
 * from the account the entry currently points at, which is why a device moved
 * between classifications appears under its new one with no historical snapshot
 * anywhere.
 *
 * `classificationId` null is not an error and must never cause a drop: the row
 * goes to غير_مصنف so that money with no owner stays visible instead of
 * disappearing from the total.
 *
 * `isFree` is the resolved account's financial status being exactly مجاني —
 * or, for a row the period's latest revision already issued, the bucket that
 * revision issued it in (owner, 2026-10-31: free status is never applied
 * retroactively to an issued invoice). It is carried on the row rather than
 * re-derived downstream because three things depend on it — the price, the
 * workbook, and the master-data fingerprint — and they must agree. Deriving it
 * three times is how a row is priced at 0.00 in one place and filed as billable
 * in another.
 */
final readonly class InvoiceRow
{
    public function __construct(
        public ProviderBillingEntry $entry,
        public ?int $classificationId,
        public ?string $classificationName,
        public ?int $entityId,
        public ?string $entityName,
        public ?string $ameenCode,
        public ?string $accountNumber,
        public CustomerDueAmount $customerDue,
        public bool $isFree,
        public string $billingFingerprint,
        public string $masterDataFingerprint,
        public ?int $customerInvoiceItemId = null,
        // Historical supplier-ratio inputs preserved for legacy corrections.
        public ?int $supplierAmountMinor = null,
        public ?int $supplierBaselineMinor = null,
        public ?int $sellPriceMinor = null,
        public ?string $pricingPolicy = null,
    ) {}

    /**
     * The one workbook this row belongs in.
     *
     * A single function returning a single key is what makes "every entry
     * appears exactly once across the whole ZIP" structural rather than a
     * property somebody has to keep remembering. The builder groups by this and
     * `InvoicePopulation` counts غير_مصنف by it, so the archive and the count
     * beside it cannot disagree about where a row went.
     *
     * Free outranks classification, exactly as it outranks every pricing rule: a
     * free device with a perfectly good classification still goes to مجاني.xlsx,
     * which is the whole point of having one file. Its التصنيف and الجهة cells
     * still carry the branch, so nothing is lost by moving the row.
     *
     * @return int|string a classification id, or a reserved bucket stem
     */
    public function workbookBucket(): int|string
    {
        if ($this->isFree) {
            return InvoiceWorkbookName::FREE;
        }

        return $this->classificationId ?? InvoiceWorkbookName::UNCLASSIFIED;
    }
}
