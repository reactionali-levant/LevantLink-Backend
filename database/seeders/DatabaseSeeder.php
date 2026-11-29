<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            DepartmentSeeder::class,
            CitySeeder::class,
            AreaSeeder::class,
            //            ClassificationSeeder::class,
            //            CustomerSeeder::class,
            PermissionSeeder::class,
            DeviceTypeSeeder::class,
            //            DeviceModelSeeder::class,
            //            DeviceSeeder::class,
            SystemServiceSeeder::class,
            InvoiceTypeSeeder::class,
            InvoiceStatusSeeder::class,
            OrderTypeSeeder::class,
            OrderStatusSeeder::class,
            //            InvoiceSeeder::class,
            PaymentWaySeeder::class,
            //            TransactionSeeder::class,
            //            OrderSeeder::class,
            TicketStatusSeeder::class,
            TicketEventTypeSeeder::class,
            TicketCategorySeeder::class,
            TicketSeeder::class,
        ]);
    }
}
