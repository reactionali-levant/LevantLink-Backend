<?php

namespace App\Services;

use App\Repositories\Interfaces\BaseInterface;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class BaseService
{
    protected ?BaseInterface $repository = null;

    public function setRepository(BaseInterface $repository): static
    {
        $this->repository = $repository;
        return $this;
    }

    public function all(): Collection|array
    {
        return $this->repository->all();
    }

    public function index(array $relations = [], array|string $columns = '*', array $filters = []): Collection|array
    {
        return $this->repository->index($relations, $columns, $filters);
    }

    public function getFiltered(array $filters = []): Collection
    {
        return $this->repository->getFiltered($filters);
    }

    public function paginateFiltered(
        array $filters = [],
        array $relations = [],
        array|string $columns = '*',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->repository->paginateFiltered($filters, $relations, $columns, $perPage);
    }
    public function create(array $data): ?Model
    {
        return $this->repository->create($data);
    }

    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool
    {
        return $this->repository->update($modelId, $payload, $attribute, $options);
    }

    public function findById(string|int $modelId, array $columns = ['*'], array $relations = [], array $appends = []): ?Model
    {
        return $this->repository->findById($modelId, $columns, $relations, $appends);
    }

    public function getByColumn(string $column, string|int $value, array $relations = []): array|Collection
    {
        return $this->repository->getByColumn($column, $value, $relations);
    }

    public function findByColumn(string $column, string|int $value, array $relations = []): ?Model
    {
        return $this->repository->findByColumn($column, $value, $relations);
    }

    public function deleteById(string|int $modelId): bool
    {
        return $this->repository->deleteById($modelId);
    }

    public function searchByColumn(string $column, int|string $search, bool $exactSearch = false): Collection|array
    {
        return $this->repository->searchByColumn($column, $search, $exactSearch);
    }

    protected function errorDataResponse(mixed $data, string $message, $code = null)
    {
        $data->status = false;
        $data->message = $message;
        if ($code) {
            $data->code = $code;
        }
        return $data;
    }
}
