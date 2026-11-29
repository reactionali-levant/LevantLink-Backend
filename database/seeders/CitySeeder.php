<?php

namespace Database\Seeders;

use App\Models\Region\City;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = [
            [
                'name' => [
                    'ar' => 'دمشق',
                    'en' => 'Damascus',
                ],
                'code' => 11,
            ],
            [
                'name' => [
                    'ar' => 'ريف دمشق',
                    'en' => 'Rif Damascus',
                ],
                'code' => 12, 
            ],
            [
                'name' => [
                    'ar' => 'حمص',
                    'en' => 'Homs',
                ],
                'code' => 31,
            ],
            [
                'name' => [
                    'ar' => 'حماة',
                    'en' => 'Hama',
                ],
                'code' => 33,
            ],
            [
                'name' => [
                    'ar' => 'القنيطرة',
                    'en' => 'Quneitra',
                ],
                'code' => 14,
            ],
            [
                'name' => [
                    'ar' => 'درعا',
                    'en' => 'Daraa',
                ],
                'code' => 15,
            ],
            [
                'name' => [
                    'ar' => 'السويداء',
                    'en' => 'Swaida',
                ],
                'code' => 16,
            ],
            [
                'name' => [
                    'ar' => 'اللاذقية',
                    'en' => 'Latakia',
                ],
                'code' => 41,
            ],
            [
                'name' => [
                    'ar' => 'طرطوس',
                    'en' => 'Tartous',
                ],
                'code' => 43,
            ],
            [
                'name' => [
                    'ar' => 'حلب',
                    'en' => 'Aleppo',
                ],
                'code' => 21,
            ],
            [
                'name' => [
                    'ar' => 'الرقة',
                    'en' => 'Raqqa',
                ],
                'code' => 22,
            ],
            [
                'name' => [
                    'ar' => 'ادلب',
                    'en' => 'Idlib',
                ],
                'code' => 23,
            ],
            [
                'name' => [
                    'ar' => 'دير الزور',
                    'en' => 'Deir al Zour',
                ],
                'code' => 51,
            ],
            [
                'name' => [
                    'ar' => 'الحسكة',
                    'en' => 'Al Hasakah',
                ],
                'code' => 52,
            ],
        ];

        foreach ($cities as $city) {
            City::updateOrCreate(
                ['code' => $city['code']],
                ['name' => $city['name']] 
            );
        }
    }
}