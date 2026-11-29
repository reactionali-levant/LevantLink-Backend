<?php

namespace App\Repositories\Eloquent\Ticket;

use App\Models\Ticket\TicketSubCategory;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Ticket\TicketSubCategoryInterface;
use Illuminate\Database\Eloquent\Collection;

class TicketSubCategoryRepository extends BaseRepository implements TicketSubCategoryInterface
{
    public function __construct(TicketSubCategory $subCategory)
    {
        $this->setModel($subCategory);
    }

    public function getForCategory(int $categoryId): Collection
    {
        return $this->model->where('category_id', $categoryId)->get();
    }
}
