<?php

namespace App\Http\Requests\User;

use App\Enums\UserStatusEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('id') ?? $this->route('user');

        return [
            "name"          => ["required", "string", "max:255"],
            "username"      => [
                "nullable",
                "string",
                "max:255",
                Rule::unique('users', 'username')->ignore($userId)
            ],
            "mobile"        => [
                "nullable",
                "string",
                "max:10",
                Rule::unique('users', 'mobile')->ignore($userId)
            ],
            "email"         => [
                "nullable",
                "email",
                Rule::unique('users', 'email')->ignore($userId)
            ],
            'status'        => ['nullable', Rule::in(UserStatusEnum::values())],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ];
    }
}
