<?php

namespace App\Http\Resources\RoleAndPermission;

use App\Http\Resources\User\UserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'permissions' => $this->whenLoaded('permissions', function () {
                return $this->permissions->map(fn($permission) => [
                    'id'   => $permission->id,
                    'name' => $permission->name,
                ]);
            }),
            'users'       => $this->whenLoaded('users', function () {
                return $this->users->map(fn($user) => [
                    'id'    => $user->id,
                    'name'  => $user->name,
                ]);
            }),
        ];
    }
}
