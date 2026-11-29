<?php

namespace App\Services\Region;

use App\Repositories\Interfaces\Region\CityInterface;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property CityInterface $repository
 */
class CityService extends BaseService
{
    public function __construct(CityInterface $cityInterface)
    {
        $this->setRepository($cityInterface);
    }

    public function getCityWithAreas(int $id): ?Model
    {
        return $this->repository->getCityByIdWithAreas($id);
    }

    public function getCityByCode(string $code): ?Model
    {
        return $this->repository->getCityByCode($code);
    }
}