<?php

namespace App\Repositories\Eloquent\Region;

use App\Models\Region\City;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\Region\CityInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;

class CityRepository extends BaseRepository implements CityInterface
{
    public function __construct(City $city)
    {
        $this->setModel($city);
    }

    public function getCityByIdWithAreas(int $id): ?Model
    {
        return $this->findById(modelId: $id, relations: ['areas']);
    }

    public function getCityById(int $id): ?Model
    {
        return $this->model->find($id);
    }

    public function getCityByCode(string $code): ?Model
    {
        return $this->findByColumn('code', $code);
    }
}