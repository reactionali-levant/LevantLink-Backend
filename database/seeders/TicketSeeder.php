<?php

namespace Database\Seeders;

use App\Enums\TicketStatusEnum;
use App\Models\Department\Department;
use App\Models\Device\CustomerDevice;
use App\Models\Device\DeviceAccount;
use App\Models\Ticket\Ticket;
use App\Models\Ticket\TicketCategory;
use App\Models\Ticket\TicketEvent;
use App\Models\Ticket\TicketSubCategory;
use App\Models\Ticket\TicketSubscriber;
use App\Models\User\Customer;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $department = Department::firstOrCreate(
            ['id' => 1],
            ['name' => ['ar' => 'الدعم الفني', 'en' => 'Technical Support']]
        );

        $category = TicketCategory::firstOrCreate(
            ['department_id' => $department->id],
            ['name' => ['ar' => 'مشاكل تقنية', 'en' => 'Technical Issues']]
        );

        $subCategory = TicketSubCategory::firstOrCreate(
            ['category_id' => $category->id],
            ['name' => ['ar' => 'انقطاع الخدمة', 'en' => 'Service Outage']]
        );

        $areaId = DB::table('areas')->value('id') ?? DB::table('areas')->insertGetId([
            'name' => 'دمشق',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $customer = Customer::firstOrCreate(
            ['id' => 1],
            [
                'full_name' => 'عميل افتراضي',
                'mobile'    => '0912345678',
                'area_id'   => $areaId,
                'type'      => 'person',
            ]
        );

        $user = User::firstOrCreate(
            ['id' => 1],
            [
                'username' => 'admin',
                'email'    => 'admin@starlink.com',
                'password' => bcrypt('password'),
            ]
        );

        $device  = CustomerDevice::first();
        $account = DeviceAccount::first();

        $ticket = Ticket::create([
            'customer_id'        => $customer->id,
            'customer_device_id' => $device?->id,
            'device_account_id'  => $account?->id,
            'owner_id'           => $user->id,
            'department_id'      => $department->id,
            'category_id'        => $category->id,
            'sub_category_id'    => $subCategory->id,
            'status_id'          => TicketStatusEnum::OPEN->value,
            'title'              => 'انقطاع في خدمة الاتصال بالإنترنت',
            'description'        => 'العميل يبلغ عن توقف الخدمة بشكل كامل منذ الصباح.',
            'seen'               => false,
        ]);

        TicketEvent::create([
            'ticket_id'     => $ticket->id,
            'event_type_id' => 1,
            'initiator_id'  => $user->id,
            'to_inbox_id'   => $user->id,
            'comment'       => 'تم إنشاء التذكرة وتعيينها للموظف المسؤول.',
        ]);

        TicketSubscriber::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => $user->id,
            'added_by_id' => $user->id,
        ]);
    }
}