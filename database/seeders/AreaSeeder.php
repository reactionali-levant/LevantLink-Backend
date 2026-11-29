<?php

namespace Database\Seeders;

use App\Models\Region\Area;
use App\Models\Region\City;
use Illuminate\Database\Seeder;

class AreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'city_code' => 11,
                'areas' => [
                    ['name' => ['ar' => 'المزة', 'en' => 'Mazzeh'], 'code' => 'DAM-MZH'],
                    ['name' => ['ar' => 'كفرسوسة', 'en' => 'Kafar Souseh'], 'code' => 'DAM-KFR'],
                    ['name' => ['ar' => 'المالكي', 'en' => 'Al-Malki'], 'code' => 'DAM-MLK'],
                    ['name' => ['ar' => 'الشعلان', 'en' => 'Al-Shaalan'], 'code' => 'DAM-SHL'],
                    ['name' => ['ar' => 'الميدان', 'en' => 'Al-Midan'], 'code' => 'DAM-MDN'],
                    ['name' => ['ar' => 'دمر البلد', 'en' => 'Dumar'], 'code' => 'DAM-DMR'],
                ],
            ],
            [
                'city_code' => 21,
                'areas' => [
                    ['name' => ['ar' => 'الشهباء', 'en' => 'Al-Shahbaa'], 'code' => 'ALP-SHB'],
                    ['name' => ['ar' => 'الفرقان', 'en' => 'Al-Furqan'], 'code' => 'ALP-FRQ'],
                    ['name' => ['ar' => 'الجميلية', 'en' => 'Al-Jamiliyah'], 'code' => 'ALP-JML'],
                    ['name' => ['ar' => 'السريان', 'en' => 'Al-Suryan'], 'code' => 'ALP-SRY'],
                    ['name' => ['ar' => 'المحافظة', 'en' => 'Al-Muhafaza'], 'code' => 'ALP-MHF'],
                ],
            ],
            [
                'city_code' => 31,
                'areas' => [
                    ['name' => ['ar' => 'الإنشاءات', 'en' => 'Al-Inshaat'], 'code' => 'HMS-INS'],
                    ['name' => ['ar' => 'الحمراء', 'en' => 'Al-Hamra'], 'code' => 'HMS-HMR'],
                    ['name' => ['ar' => 'الوعر', 'en' => 'Al-Waer'], 'code' => 'HMS-WAR'],
                    ['name' => ['ar' => 'عكرمة', 'en' => 'Akrama'], 'code' => 'HMS-AKR'],
                ],
            ],
            [
                'city_code' => 41,
                'areas' => [
                    ['name' => ['ar' => 'الزراعة', 'en' => 'Al-Ziraa'], 'code' => 'LTK-ZRA'],
                    ['name' => ['ar' => 'الصليبة', 'en' => 'Al-Slaybeh'], 'code' => 'LTK-SLB'],
                    ['name' => ['ar' => 'المشروع السابع', 'en' => '7th Project'], 'code' => 'LTK-PR7'],
                    ['name' => ['ar' => 'الأوقاف', 'en' => 'Al-Awqaf'], 'code' => 'LTK-AWQ'],
                ],
            ],
        ];

        foreach ($data as $item) {
            $city = City::where('code', $item['city_code'])->first();

            if ($city) {
                foreach ($item['areas'] as $area) {
                    Area::updateOrCreate(
                        ['code' => $area['code']],
                        [
                            'name'    => $area['name'],
                            'city_id' => $city->id,
                        ]
                    );
                }
            }
        }
    }
}
