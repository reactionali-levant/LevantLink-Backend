<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class BaseRepository implements BaseInterface
{
    protected Model $model;

    public function setModel(Model $model): BaseRepository
    {
        $this->model = $model;

        return $this;
    }

    public function all(): Collection|array
    {
        return $this->model->all();
    }

    public function index(
        array $relations = [],
        array|string $columns = '*',
        array $filters = []
    ): Collection|array {
        $query = $this->model
            ->newQuery()
            ->select($columns)
            ->with($relations);

        if (method_exists($this->model, 'scopeFilter')) {
            $query->filter($filters);
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function getFiltered(array $filters = []): Collection
    {
        if (method_exists($this->model, 'scopeFilter')) {
            return $this->model->filter($filters)->get();
        }

        return $this->model->all();
    }

    public function paginateFiltered(
        array $filters = [],
        array $relations = [],
        array|string $columns = '*',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model
            ->newQuery()
            ->select($columns)
            ->with($relations);

        if (method_exists($this->model, 'scopeFilter')) {
            $query->filter($filters);
        }

        return $query->orderBy('id', 'desc')->paginate($perPage);
    }

    public function findById(
        string|int $modelId,
        array $columns = ['*'],
        array $relations = [],
        array $appends = []
    ): ?Model {
        $model = $this->model
            ->select($columns)
            ->with($relations)
            ->find($modelId);

        if ($model && ! empty($appends)) {
            $model->append($appends);
        }

        return $model;
    }

    public function findByIdSelectedIds(
        array $ids,
        array $relations = []
    ) {
        return $this->model
            ->with($relations)
            ->find($ids);
    }

    public function findTrashedById(int $modelId)
    {
        return $this->model
            ->withTrashed()
            ->findOrFail($modelId);
    }

    public function findOnlyTrashedById(int $modelId)
    {
        return $this->model
            ->onlyTrashed()
            ->findOrFail($modelId);
    }

    public function create(array $payload): ?Model
    {
        $fillable = $this->model->getFillable();

        $filteredPayload = array_intersect_key(
            $payload,
            array_flip($fillable)
        );

        return $this->model->create($filteredPayload);
    }

    public function update(
        string|int $modelId,
        array $payload,
        string $attribute = 'id',
        array $options = []
    ): bool {
        return $this->model
            ->where($attribute, $modelId)
            ->update($payload);
    }

    public function updateByModel(
        Model $model,
        array $payload
    ): bool {
        $fillable = $this->model->getFillable();

        $filteredPayload = array_intersect_key(
            $payload,
            array_flip($fillable)
        );

        return $model->update($filteredPayload);
    }

    public function deleteById(string|int $modelId): bool
    {
        return $this->findById($modelId)->delete();
    }

    public function deleteByModel(Model $model): bool
    {
        return $model->delete();
    }

    public function findByColumn(
        string $column,
        int|string $value,
        array $relations = []
    ): ?Model {
        return $this->model
            ->with($relations)
            ->where($column, $value)
            ->first();
    }

    public function getByColumn(
        string $column,
        int|string $value,
        array $relations = []
    ): Collection|array {
        return $this->model
            ->where($column, $value)
            ->with($relations)
            ->get();
    }
    public function paginateByColumn(
        string $column,
        int|string $value,
        array $relations = [],
        $perPage = 15
    ) {
        return $this->model
            ->where($column, $value)
            ->with($relations)
            ->paginate($perPage);
    }


    public function updateByColumn(
        string $column,
        mixed $value,
        array $payload
    ): bool {
        return $this->model
            ->where($column, $value)
            ->update($payload);
    }

    public function searchByColumn(
        string $column,
        int|string $search,
        bool $exactSearch = false
    ): Collection|array {
        $searchValue = $exactSearch
            ? $search
            : "%{$search}%";

        $operator = $exactSearch ? '=' : 'like';

        return $this->model
            ->where($column, $operator, $searchValue)
            ->get();
    }

    public function updateOrCreate(array $attributes, array $values)
    {
        return $this->model->updateOrCreate($attributes, $values);
    }
}
