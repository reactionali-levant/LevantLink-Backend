<?php

namespace App\Repositories\Interfaces\Service;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;

interface ServiceInterface extends BaseInterface
{
    public function getSortedByPrice(string $direction = 'asc'): Collection;
}