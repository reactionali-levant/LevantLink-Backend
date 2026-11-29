<?php

namespace App\Services\Ticket;

use App\Repositories\Interfaces\Ticket\TicketCategoryInterface;
use App\Services\BaseService;

/**
 * @property TicketCategoryInterface $repository
 */
class TicketCategoryService extends BaseService
{
    public function __construct(TicketCategoryInterface $categoryInterface)
    {
        $this->setRepository($categoryInterface);
    }
}
