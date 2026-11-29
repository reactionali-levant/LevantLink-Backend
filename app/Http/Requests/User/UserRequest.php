<?php

namespace App\Http\Requests\User;

use App\Enums\UserStatusEnum;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UserRequest extends BaseRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->route('id');

        return [
            "name" => ["required","string"],
            "username" => ["required","string"],
            "mobile"=> ["required","string","max:10"],
            "email"    => ["nullable", "email", Rule::unique('users', 'email')->ignore($userId)], 
            "password" => ["required", "string", "min:8"], 
            'status' => ['nullable', Rule::in(UserStatusEnum::values())],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ];
    }
}
