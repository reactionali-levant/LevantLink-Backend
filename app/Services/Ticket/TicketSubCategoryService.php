<?php

namespace App\Services\Ticket;

use App\Repositories\Interfaces\Ticket\TicketSubCategoryInterface;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Collection;

/**
 * @property TicketSubCategoryInterface $repository
 */
class TicketSubCategoryService extends BaseService
{
    public function __construct(TicketSubCategoryInterface $subCategoryInterface)
    {
        $this->setRepository($subCategoryInterface);
    }

    public function getForCategory(int $categoryId): Collection
    {
        return $this->repository->getForCategory($categoryId);
    }
}
