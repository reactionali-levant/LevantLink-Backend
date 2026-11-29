<?php

namespace Database\Seeders;

use App\Enums\ServiceTypeEnum;
use App\Enums\StaticSystemServiceEnum;
use App\Models\Service\Service;
use Illuminate\Database\Seeder;

class SystemServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (StaticSystemServiceEnum::cases() as $systemService) {
            $isDaysDifference = $systemService === StaticSystemServiceEnum::DAYS_DIFFERENCE;

            Service::updateOrCreate(
                ['id' => $systemService->value],
                [
                    'name'  => [
                        'ar' => $systemService->label(),
                        'en' => $systemService->nameEn(),
                    ],
                    'price' => 0,
                    'type'  => $systemService->type()->value,
                    'change_fee' => 0,
                    'upgrade_fee' => 0,
                    'downgrade_fee' => 0,
                ]
            );
        }
    }
}
