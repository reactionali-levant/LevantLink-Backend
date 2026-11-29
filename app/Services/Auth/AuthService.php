<?php

namespace App\Services\Auth;

use App\Enums\UserStatusEnum;
use App\Models\User\User;
use App\Repositories\Interfaces\User\UserInterface;
use App\Services\BaseService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Hash;

/**
 * @property UserInterface $repository
 */
class AuthService extends BaseService
{
    public function __construct(UserInterface $userInterface)
    {
        $this->setRepository($userInterface);
    }

    public function login(array $credentials): ?array
    {
        /** @var User|null $user */
        $user = $this->repository->findByEmail($credentials['email']);

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return null;
        }

        $statusValue = $user->status instanceof UserStatusEnum ? $user->status->value : $user->status;

        if ($statusValue !== UserStatusEnum::ACTIVE->value) {
            return null;
        }

        $token = $user->createToken('UserAuthToken')->accessToken;

        return [
            'token' => $token,
            'user'  => $user->load('roles'),
        ];
    }

    public function getProfile(?Authenticatable $user): ?User
    {
        if (! $user) {
            return null;
        }

        /** @var User $user */
        return $user->load(['roles', 'permissions']);
    }

    public function logout(?Authenticatable $user): bool
    {
        if ($user && method_exists($user, 'token')) {
            $token = $user->token();

            if ($token) {
                $token->revoke();
                return true;
            }
        }

        return false;
    }
}