<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface BaseInterface
{
    public function all(): Collection|array;
    public function index(array $relations = [], array|string $columns = '*', array $filters = []): Collection|array;
    public function create(array $payload): ?Model;
    public function update(string|int $modelId, array $payload, string $attribute = 'id', array $options = []): bool;
    public function findById(string|int $modelId, array $columns = ['*'], array $relations = [], array $appends = []): ?Model;
    public function getByColumn(string $column, string|int $value, array $relations = []): array|Collection;
    public function findByColumn(string $column, string|int $value, array $relations = []): ?Model;
    public function deleteById(string|int $modelId): bool;
    public function searchByColumn(string $column, int|string $search, bool $exactSearch = false): Collection|array;
    public function getFiltered(array $filters = []): Collection;
    public function updateByModel(Model $model, array $payload): bool;
    public function updateOrCreate(array $attributes, array $values);
    public function paginateFiltered(
        array $filters = [],
        array $relations = [],
        array|string $columns = '*',
        int $perPage = 15
    ): LengthAwarePaginator;

    public function paginateByColumn(
        string $column,
        int|string $value,
        array $relations = [],
        $perPage = 15
    );
}
