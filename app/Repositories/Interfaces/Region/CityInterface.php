<?php

namespace App\Repositories\Interfaces\Region;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface CityInterface extends BaseInterface
{
    public function getCityByIdWithAreas(int $id): ?Model;
    public function getCityById(int $id): ?Model;
    public function getCityByCode(string $code): ?Model;
}