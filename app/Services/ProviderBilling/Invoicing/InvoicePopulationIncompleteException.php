<?php

declare(strict_types=1);

namespace App\Services\ProviderBilling\Invoicing;

use RuntimeException;

/**
 * One or more entries could not be priced. The generator rolls back the entire
 * export and the controller identifies the entries that need attention.
 */
final class InvoicePopulationIncompleteException extends RuntimeException
{
    /** @param list<array{entryId:int,accountNumber:?string,reason:string}> $rejections */
    public function __construct(public readonly array $rejections)
    {
        parent::__construct('invoice_population_incomplete');
    }
}
