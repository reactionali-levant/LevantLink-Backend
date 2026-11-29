<?php

namespace Database\Seeders;

use App\Enums\UserStatusEnum;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::firstOrCreate([
            'email' => 'admin@example.com',
        ], [
            'name'     => 'Admin User',
            'username' => 'admin',
            'mobile'   => '0912345678',
            'password' => Hash::make('password123'),
            'status'   => UserStatusEnum::ACTIVE->value,
        ]);

        User::firstOrCreate([
            'email' => 'disabled@example.com',
        ], [
            'name'     => 'Test Disabled User',
            'username' => 'test_user',
            'mobile'   => '0987654321',
            'password' => Hash::make('password123'),
            'status'   => UserStatusEnum::DISABLED->value,
        ]);

        User::factory(10)->create();
    }
}