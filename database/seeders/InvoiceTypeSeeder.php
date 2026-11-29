<?php

namespace Database\Seeders;

use App\Enums\InvoiceTypeEnum;
use App\Models\Invoice\InvoiceType;
use Illuminate\Database\Seeder;

class InvoiceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (InvoiceTypeEnum::cases() as $type) {
            InvoiceType::firstOrCreate(['name' => $type->value]);
        }
    }
}
