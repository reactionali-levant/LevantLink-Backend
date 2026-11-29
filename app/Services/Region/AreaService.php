<?php

namespace App\Services\Region;

use App\Repositories\Interfaces\Region\AreaInterface;
use App\Services\BaseService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property AreaInterface $repository
 */
class AreaService extends BaseService
{
    public function __construct(AreaInterface $areaInterface)
    {
        $this->setRepository($areaInterface);
    }

    public function getByCityId(int $cityId): Collection
    {
        return $this->repository->getByCityId($cityId);
    }

    public function findByCode(string $code): ?Model
    {
        return $this->repository->findByCode($code);
    }

    public function getWithCity(): Collection
    {
        return $this->repository->getWithCity();
    }

    public function getWithCustomersCount(): Collection
    {
        return $this->repository->getWithCustomersCount();
    }
}