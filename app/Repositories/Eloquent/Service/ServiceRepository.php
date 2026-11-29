<?php

namespace App\Repositories\Eloquent\Service;

use App\Models\Service\Service;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Service\ServiceInterface;
use Illuminate\Database\Eloquent\Collection;

class ServiceRepository extends BaseRepository implements ServiceInterface
{
    public function __construct(Service $service)
    {
        $this->setModel($service);
    }

    public function getSortedByPrice(string $direction = 'asc'): Collection
    {
        $direction = in_array(strtolower($direction), ['asc', 'desc']) ? $direction : 'asc';
        return $this->model->orderBy('price', $direction)->get();
    }
}