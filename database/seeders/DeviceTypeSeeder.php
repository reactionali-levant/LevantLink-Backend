<?php

namespace Database\Seeders;

use App\Models\Device\DeviceType;
use Illuminate\Database\Seeder;

class DeviceTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'name' => [
                    'ar' => 'راوتر',
                    'en' => 'Router',
                ],
            ],
            [
                'name' => [
                    'ar' => 'ستارلينك',
                    'en' => 'Starlink',
                ],
            ],
            [
                'name' => [
                    'ar' => 'واي فاي',
                    'en' => 'Wifi',
                ],
            ],
        ];

        foreach ($types as $type) {
            DeviceType::firstOrCreate(['name' => $type['name']]);
        }
    }
}