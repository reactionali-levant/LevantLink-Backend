<?php

namespace Database\Seeders;

use App\Enums\InvoiceStatusEnum;
use App\Models\Invoice\InvoiceStatus;
use Illuminate\Database\Seeder;

class InvoiceStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (InvoiceStatusEnum::cases() as $status) {
            InvoiceStatus::firstOrCreate(['name' => $status->value]);
        }
    }
}
