<?php

namespace App\Services\User;

use App\Enums\UserStatusEnum;
use App\Models\Role\Role;
use App\Repositories\Interfaces\User\UserInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;

/**
 * @property UserInterface $repository
 */
class UserService extends BaseService
{
    public function __construct(UserInterface $userInterface)
    {
        $this->setRepository($userInterface);
    }

    public function findByEmail(string $email): ?Model
    {
        return $this->repository->findByEmail($email);
    }

    public function findByUsername(string $username): ?Model
    {
        return $this->repository->findByUsername($username);
    }

    public function findByMobile(string $mobile): ?Model
    {
        return $this->repository->findByMobile($mobile);
    }

    public function getByStatus(UserStatusEnum $status): Collection
    {
        return $this->repository->getByStatus($status);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        return $this->repository->updatePassword($userId, $newPassword);
    }

    public function updateMyPassword(string $oldPassword, string $newPassword): bool
    {
        return $this->repository->updateMyPassword($oldPassword, $newPassword);
    }

    public function changeStatus(int $userId, UserStatusEnum $newStatus): bool
    {
        return $this->repository->changeStatus($userId, $newStatus);
    }

    public function assignRole(int $userId, string|array $roles): bool
    {
        return $this->repository->assignRole($userId, $roles);
    }

    public function removeRole(Model $user, string $role): Model
    {
        $this->repository->removeRole($user, $role);

        return $user->load('roles');
    }

    public function syncRoles(Model $user, array $roles): Model
    {
        $this->repository->syncRoles($user, $roles);

        return $user->load('roles');
    }

    public function getAllRoles(): Collection
    {
        return $this->repository->getAllRoles();
    }

    public function paginateFilteredRoles(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginateFilteredRoles($filters, $perPage);
    }

    public function getAllPermissions(): Collection
    {
        return $this->repository->getAllPermissions();
    }

    public function createRole(array $data): Role
    {
        $role = Role::findOrCreate($data['name'], 'api');

        if (! empty($data['permissions'])) {
            $permissionModels = collect($data['permissions'])->map(function ($permissionName) {
                return Permission::findOrCreate($permissionName, 'api');
            });

            $role->syncPermissions($permissionModels);
        }

        return $role;
    }

    public function updateRolePermissions(Role $role, array $permissions): Role
    {
        $permissionModels = collect($permissions)->map(function ($permissionName) {
            return Permission::findOrCreate($permissionName, 'api');
        });
        $role->syncPermissions($permissionModels);

        return $role;
    }

    public function findRoleById(int $id): ?Role
    {
        return Role::find($id);
    }
}
