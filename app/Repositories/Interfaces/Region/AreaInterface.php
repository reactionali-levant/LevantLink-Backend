<?php

namespace App\Repositories\Interfaces\Region;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface AreaInterface extends BaseInterface
{
    public function getByCityId(int $cityId): Collection;
    public function findByCode(string $code): ?Model;
    public function getWithCity(): Collection;
    public function getWithCustomersCount(): Collection;
}