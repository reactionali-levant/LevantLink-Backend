<?php

namespace App\Repositories\Interfaces\User;

use App\Enums\UserStatusEnum;
use App\Models\Role\Role;
use App\Repositories\Interfaces\BaseInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;

interface UserInterface extends BaseInterface
{
    public function findByEmail(string $email): ?Model;
    public function findByUsername(string $username): ?Model;
    public function findByMobile(string $mobile): ?Model;
    public function getByStatus(UserStatusEnum $status): Collection;
    public function updatePassword(int $userId, string $newPassword): bool;
    public function updateMyPassword(string $oldPassword, string $newPassword): bool;
    public function changeStatus(int $userId, UserStatusEnum $newStatus): bool;
    public function assignRole(int $userId, string|array $roles): bool;
    public function removeRole(Model $user, string $role): bool;
    public function syncRoles(Model $user, array $roles): bool;
    public function getAllRoles(): Collection;
    public function paginateFilteredRoles(array $filters = [], int $perPage = 15): LengthAwarePaginator;
    public function getAllPermissions(): Collection;
    public function createRole(string $name, array $permissions = []): Role;
    public function updatePermission(int $permissionId, string $newName): Permission;
}