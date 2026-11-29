<?php

namespace App\Repositories\Eloquent\Ticket;

use App\Models\Ticket\TicketCategory;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Ticket\TicketCategoryInterface;

class TicketCategoryRepository extends BaseRepository implements TicketCategoryInterface
{
    public function __construct(TicketCategory $category)
    {
        $this->setModel($category);
    }
}
