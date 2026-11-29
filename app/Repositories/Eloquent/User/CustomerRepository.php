<?php

namespace App\Repositories\Eloquent\User;

use App\Enums\CustomerTypeEnum;
use App\Models\User\Customer;
use App\Repositories\Eloquent\BaseRepository;
use App\Repositories\Interfaces\User\CustomerInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class CustomerRepository extends BaseRepository implements CustomerInterface
{
    public function __construct(Customer $customer)
    {
        $this->setModel($customer);
    }

    public function getPersonAndCompany(array $filters = [], array $relations = [], $columns = ['*'], int $perPage = 15): LengthAwarePaginator
    {
        $relations = array_unique(array_merge(['area'], $relations));

        $query = $this->model
            ->newQuery()
            ->whereIn('type', [CustomerTypeEnum::PERSON->value, CustomerTypeEnum::COMPANY->value]);

        if (!empty($filters) && method_exists($query->getModel(), 'scopeFilter')) {
            $query->filter($filters);
        }

        return $query->with($relations)->select($columns)->latest()->paginate($perPage);
    }

    public function findByEmail(string $email): ?Model
    {
        return $this->findByColumn('email', $email);
    }

    public function findByCustomerId(int $id): ?Model
    {
        return $this->model->where('id', $id)->with('area')->get();
    }

    public function findByMobile(string $mobile): ?Model
    {
        return $this->findByColumn('mobile', $mobile);
    }

    public function search(string $term): ?Model
    {
        return $this->model
            ->where(function ($query) use ($term) {
                $query->where('mobile', $term)
                    ->orWhere('email', $term)
                    ->orWhere('full_name', 'like', '%' . $term . '%');
            })
            ->orderByDesc('id')
            ->first();
    }

    public function getByAreaId(int $areaId): Collection
    {
        return $this->getByColumn('area_id', $areaId);
    }

    public function getByType(CustomerTypeEnum $type): Collection
    {
        return $this->getByColumn('type', $type->value);
    }

    public function getWithArea(int $id): ?Model
    {
        return $this->model->with('area')->find($id);
    }
}
