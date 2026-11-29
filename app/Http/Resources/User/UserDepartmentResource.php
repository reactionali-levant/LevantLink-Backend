<?php

namespace App\Http\Resources\User;

use App\Enums\UserStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserDepartmentResource extends JsonResource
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
            'status'      => $statusEnum ? [
                'slug' => (string) $statusEnum->value,
                'name' => $statusEnum->label(),
            ] : null,
            'department'  => $this->whenLoaded('department', function () {
                if (! $this->department) {
                    return null;
                }

                $name = $this->department->getRawOriginal('name') ?? $this->department->name;

                if (is_string($name)) {
                    $decoded = json_decode($name, true);
                    $name = is_array($decoded) ? $decoded : $name;
                }

                if (is_array($name)) {
                    return $name['ar'] ?? $name['en'] ?? reset($name) ?? null;
                }

                return $this->department->name;
            }),
            'roles'       => $this->whenLoaded('roles', fn() => $this->roles->pluck('name')),
            'created_at'  => $this->created_at?->toDateTimeString(),
            'updated_at'  => $this->updated_at?->toDateTimeString(),
        ];
    }
}
