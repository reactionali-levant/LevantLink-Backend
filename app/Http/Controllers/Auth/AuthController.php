<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
//use App\Http\Requests\User\RegisterRequest;
use App\Http\Requests\User\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Services\Auth\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(protected AuthService $authService) {}

    /*
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        if (! $result) {
            return $this->errorResponse(__('auth.register_failed'), 400);
        }

        return $this->successResponse(
            [
                'token' => $result['token'],
                'user'  => UserResource::make($result['user']),
            ],
            __('auth.register_success'),
            201
        );
    }
    */

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (! $result) {
            return $this->errorResponse(__('auth.failed'), 401);
        }

        return $this->successResponse(
            [
                'token' => $result['token'],
                'user'  => UserResource::make($result['user']),
            ],
            __('auth.login_success'),
            200
        );
    }

    public function me(Request $request): JsonResponse
    {
        $user = $this->authService->getProfile($request->user());

        if (! $user) {
            return $this->errorResponse(__('auth.user_not_found'), 404);
        }

        return $this->successResponse(
            UserResource::make($user),
            __('auth.profile_retrieved'),
            200
        );
    }

    public function logout(Request $request): JsonResponse
    {
        $result = $this->authService->logout($request->user());

        if (! $result) {
            return $this->errorResponse(__('auth.logout_failed'), 400);
        }

        return $this->successResponse(null, __('auth.logout_success'));
    }
}
