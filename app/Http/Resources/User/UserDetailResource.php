<?php

namespace App\Http\Resources\User;

use App\Enums\UserStatusEnum;
use App\Http\Resources\Department\DepartmentListResource;
use Illuminate\Http\Request;

class UserDetailResource extends UserResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $statusEnum = $this->status instanceof UserStatusEnum
            ? $this->status
            : UserStatusEnum::tryFrom((string) ($this->status->value ?? $this->status));

        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'username'    => $this->username,
            'email'       => $this->email,
            'mobile'      => $this->mobile,
            'department'  => DepartmentListResource::make($this->whenLoaded('department')),
            'roles'       => $this->whenLoaded('roles', fn() => $this->roles->pluck('name')),
            'created_at'  => $this->created_at?->toDateTimeString(),
            'status'      => $statusEnum ? [
                'slug' => (string) $statusEnum->value,
                'name' => $statusEnum->label(),
            ] : null,
        ];
    }
}
