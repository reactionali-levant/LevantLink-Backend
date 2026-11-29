<?php

namespace App\Repositories\Interfaces\Ticket;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;

interface TicketSubCategoryInterface extends BaseInterface
{
    public function getForCategory(int $categoryId): Collection;
}
