<?php

namespace App\Repositories\Eloquent\Invoice;

use App\Models\Invoice\InvoiceItem;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Invoice\InvoiceItemInterface;

class InvoiceItemRepository extends BaseRepository implements InvoiceItemInterface
{
    public function __construct(InvoiceItem $invoiceItem)
    {
        $this->setModel($invoiceItem);
    }
}
