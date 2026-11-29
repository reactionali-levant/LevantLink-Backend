<?php

namespace App\Repositories\Eloquent\User;

use App\Enums\UserStatusEnum;
use App\Models\Role\Role;
use App\Models\User\User;
use App\Repositories\Interfaces\User\UserInterface;
use App\Repositories\Eloquent\BaseRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;

class UserRepository extends BaseRepository implements UserInterface
{
    public function __construct(User $user)
    {
        $this->setModel($user);
    }

    public function findByEmail(string $email): ?Model
    {
        return $this->findByColumn("email", $email);
    }

    public function findByUsername(string $username): ?Model
    {
        return $this->findByColumn("username", $username);
    }

    public function findByMobile(string $mobile): ?Model
    {
        return $this->findByColumn("mobile", $mobile);
    }

    public function getByStatus(UserStatusEnum $status): Collection
    {
        return $this->getByColumn("status", $status->value);
    }

    public function updateMyPassword(string $oldPassword, string $newPassword): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if (! Hash::check($oldPassword, $user->password)) {
            return false;
        }

        return $user->update([
            'password' => Hash::make($newPassword)
        ]);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $user = $this->findById($userId);

        if (! $user) {
            return false;
        }

        return $user->update([
            'password' => Hash::make($newPassword)
        ]);
    }

    public function changeStatus(int $userId, UserStatusEnum $newStatus): bool
    {
        return $this->update($userId, [
            'status' => $newStatus->value
        ]);
    }

    public function assignRole(int $userId, string|array $roles): bool
    {
        $user = $this->findById($userId);
        if (! $user) return false;

        $user->assignRole($roles);
        return true;
    }

    public function removeRole(Model $user, string $role): bool
    {
        return (bool) $user->removeRole($role);
    }

    public function syncRoles(Model $user, array $roles): bool
    {
        return (bool) $user->syncRoles($roles);
    }

    public function getAllRoles(): Collection
    {
        return Role::query()->select(['id', 'name', 'guard_name'])->get();
    }

    public function paginateFilteredRoles(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Role::query()
            ->select(['id', 'name', 'guard_name'])
            ->with('permissions')
            ->filter($filters)
            ->paginate($perPage);
    }

    public function getAllPermissions(): Collection
    {
        return Permission::query()
            ->select(['id', 'name', 'guard_name'])
            ->where('guard_name', 'api')
            ->orderBy('name')
            ->get();
    }

    public function createRole(string $name, array $permissions = []): Role
    {
        $role = Role::create(['name' => $name]);

        if (! empty($permissions)) {
            $role->syncPermissions($permissions);
        }

        return $role->load('permissions');
    }

    public function updatePermission(int $permissionId, string $newName): Permission
    {
        $permission = Permission::findOrFail($permissionId);
        $permission->update(['name' => $newName]);

        return $permission;
    }
}
