<?php

namespace App\Repositories\Interfaces\User;

use App\Enums\CustomerTypeEnum;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface CustomerInterface extends BaseInterface
{
    public function getPersonAndCompany(array $filters = [], array $relations = [], $columns = ['*'], int $perPage = 15): LengthAwarePaginator;
    public function findByEmail(string $email): ?Model;
    public function findByMobile(string $mobile): ?Model;
    public function search(string $term): ?Model;
    public function getByAreaId(int $areaId): Collection;
    public function getByType(CustomerTypeEnum $type): Collection;
    public function getWithArea(int $id): ?Model;
    public function findByCustomerId(int $id): ?Model;
}
