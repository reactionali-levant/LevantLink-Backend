<?php

namespace App\Http\Controllers\User;

use App\Enums\UserStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Role\AssignRoleRequest;
use App\Http\Requests\User\ChangeMyPasswordRequest;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\User\UpdatePasswordRequest;
use App\Http\Requests\Role\UpdateRolePermissionsRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UserRequest;
use App\Http\Resources\RoleAndPermission\PermissionResource;
use App\Http\Resources\RoleAndPermission\RoleResource;
use App\Http\Resources\User\UserDetailResource;
use App\Http\Resources\User\UserResource;
use App\Models\Role\Role;
use App\Models\User\User;
use App\Services\User\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(User::filterKeys());

        $users = $this->userService->paginateFiltered(
            $filters,
            ['department', 'roles'],
            '*',
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            UserResource::collection($users),
            User::getAvailableFilters(),
            __('user.fetched_successfully')
        );
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (!$user)
            return $this->errorResponse(__('user.not_found'), 404);

        $user->load(['department', 'roles', 'permissions']);

        return $this->successResponse(UserDetailResource::make($user), __('user.details_fetched'));
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = $this->userService->create($request->validated());

        return $this->successResponse(UserResource::make($user), __('user.created_successfully'), 201);
    }

    public function update(UpdateUserRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $this->userService->update($id, $request->validated());

        $user->refresh();

        return $this->successResponse(UserResource::make($user), __('user.updated_successfully'));
    }

    public function deleteUser(int $id): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $this->userService->deleteById($id);

        return $this->successResponse(null, __('user.deleted_successfully'));
    }

    public function changeUserStatus(int $id, UserStatusEnum $status): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $currentStatus = $user->status instanceof UserStatusEnum ? $user->status->value : $user->status;

        if ($currentStatus === $status->value) {
            return $this->errorResponse(__('user.already_in_status', ['status' => $status->label()]), 400);
        }

        $this->userService->changeStatus($id, $status);

        $user->refresh();

        return $this->successResponse(UserResource::make($user), __('user.status_updated_successfully'));
    }

    public function updatePassword(UpdatePasswordRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $validated = $request->validated();
        $this->userService->updatePassword($id, $validated['password']);

        return $this->successResponse(null, __('user.password_updated_successfully'));
    }

    public function changeMyPassword(ChangeMyPasswordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $updated = $this->userService->updateMyPassword(
            $validated['old_password'],
            $validated['new_password']
        );

        if (! $updated) {
            return $this->errorResponse(__('user.incorrect_current_password'), 400);
        }

        return $this->successResponse(null, __('user.password_changed_successfully'));
    }

    public function syncRoles(AssignRoleRequest $request, int $id): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $updatedUser = $this->userService->syncRoles($user, $request->validated('roles'));

        return $this->successResponse(UserResource::make($updatedUser), __('user.roles_updated_successfully'));
    }

    public function removeRole(int $id, string $role): JsonResponse
    {
        $user = $this->userService->findById($id);

        if (! $user) {
            return $this->errorResponse(__('user.not_found'), 404);
        }

        $updatedUser = $this->userService->removeRole($user, $role);

        return $this->successResponse(UserResource::make($updatedUser), __('user.role_removed_successfully'));
    }

    public function indexRoles(Request $request): JsonResponse
    {
        $filters = $request->only(Role::filterKeys());

        $roles = $this->userService->paginateFilteredRoles(
            $filters,
            $request->integer('per_page', 15)
        );

        return $this->sendResponseWithPaginate(
            RoleResource::collection($roles),
            Role::getAvailableFilters(),
            __('user.roles_fetched_successfully')
        );
    }

    public function showRole(int $id): JsonResponse
    {
        $role = $this->userService->findRoleById($id);

        if (! $role) {
            return $this->errorResponse(__('user.role_not_found'), 404);
        }

        $role->load([
            'permissions' => function ($query) {
                $query->select('permissions.id', 'permissions.name');
            },
            'users' => function ($query) {
                $query->select('users.id', 'users.name');
            }
        ]);

        return $this->successResponse(RoleResource::make($role), __('user.role_details_fetched'));
    }

    public function indexPermissions(): JsonResponse
    {
        $permissions = $this->userService->getAllPermissions();

        return $this->successResponse(PermissionResource::collection($permissions), __('user.permissions_fetched_successfully'));
    }

    public function storeRole(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->userService->createRole($request->validated());
        $role->load('permissions');

        return $this->successResponse(RoleResource::make($role), __('user.role_created_successfully'), 201);
    }

    public function updateRolePermissions(UpdateRolePermissionsRequest $request, int $id): JsonResponse
    {
        $role = $this->userService->findRoleById($id);

        if (! $role) {
            return $this->errorResponse(__('user.role_not_found'), 404);
        }

        $updatedRole = $this->userService->updateRolePermissions($role, $request->validated('permissions'));
        $updatedRole->load('permissions');

        return $this->successResponse(RoleResource::make($updatedRole), __('user.role_permissions_updated_successfully'));
    }
}
