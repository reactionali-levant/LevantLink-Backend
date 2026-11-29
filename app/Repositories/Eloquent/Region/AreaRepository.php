<?php

namespace App\Repositories\Eloquent\Region;

use App\Models\Region\Area;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Region\AreaInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class AreaRepository extends BaseRepository implements AreaInterface
{
    public function __construct(Area $area)
    {
        $this->setModel($area);
    }

    public function getByCityId(int $cityId): Collection
    {
        return $this->getByColumn("city_id", $cityId);
    }

    public function findByCode(string $code): ?Model
    {
        return $this->findByColumn("code", $code);
    }

    public function getWithCity(): Collection
    {
        return $this->model->with("city")->get();
    }

    public function getWithCustomersCount(): Collection
    {
        return $this->model->query()->withCount("customers")->get();
    }
}