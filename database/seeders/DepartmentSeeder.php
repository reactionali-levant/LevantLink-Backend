<?php

namespace Database\Seeders;

use App\Enums\UserStatusEnum;
use App\Models\Department\Department;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DepartmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $manager = User::firstOrCreate([
            'email' => 'managerIT@example.com',
        ],[
            'name' => 'Manager User',
            'username' => 'admin',
            'mobile' => '0912345678',
            'password' => Hash::make('password123'),
            'status' => UserStatusEnum::ACTIVE->value,
        ]);
        $departments = [
            [
                'key'  => 'IT',
                'name' => ['ar' => 'تقنية المعلومات', 'en' => 'IT'],
            ],
            [
                'key'  => 'Sales',
                'name' => ['ar' => 'المبيعات', 'en' => 'Sales'],
            ],
            [
                'key'  => 'HR',
                'name' => ['ar' => 'الموارد البشرية', 'en' => 'HR'],
            ],
        ];

        foreach ($departments as $department) {
            $managerId = $department['key'] == 'IT' ? $manager->id : null ;
            Department::firstOrCreate(
                ['name->en' => $department['key']],
                [
                    'name'       => $department['name'],
                    'manager_id' => $managerId,
                ]
            );
        }
    }
}
