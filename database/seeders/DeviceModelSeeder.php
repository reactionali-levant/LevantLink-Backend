<?php

namespace Database\Seeders;

use App\Models\Device\DeviceModel;
use App\Models\Device\DeviceType;
use Illuminate\Database\Seeder;

class DeviceModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $routerType = DeviceType::where('name->en', 'Router')->first();
        $dishType   = DeviceType::where('name->en', 'Satellite Dish')->first();
        $meshType   = DeviceType::where('name->en', 'Mesh Node')->first();
        $psuType    = DeviceType::where('name->en', 'Power Supply Unit')->first();

        $models = [];

        if ($routerType) {
            $models[] = [
                'device_type_id' => $routerType->id,
                'name' => ['en' => 'Starlink Gen 2 Standard Actuated', 'ar' => 'ستارلينك الجيل الثاني قياسي']
            ];
            $models[] = [
                'device_type_id' => $routerType->id,
                'name' => ['en' => 'Starlink Gen 3 Standard', 'ar' => 'ستارلينك الجيل الثالث قياسي']
            ];
            $models[] = [
                'device_type_id' => $routerType->id,
                'name' => ['en' => 'Starlink High Performance', 'ar' => 'ستارلينك الأداء العالي']
            ];
            $models[] = [
                'device_type_id' => $routerType->id,
                'name' => ['en' => 'TP-Link Archer AX55', 'ar' => 'تي بي لينك أرشر AX55']
            ];
        }

        if ($dishType) {
            $models[] = [
                'device_type_id' => $dishType->id,
                'name' => ['en' => 'Standard Dish V2', 'ar' => 'طبق قياسي الإصدار الثاني']
            ];
            $models[] = [
                'device_type_id' => $dishType->id,
                'name' => ['en' => 'Flat High Performance', 'ar' => 'طبق مسطح عالي الأداء']
            ];
            $models[] = [
                'device_type_id' => $dishType->id,
                'name' => ['en' => 'Enterprise Terminal', 'ar' => 'طرفية المؤسسات']
            ];
        }

        if ($meshType) {
            $models[] = [
                'device_type_id' => $meshType->id,
                'name' => ['en' => 'Starlink Mesh Node Gen 2', 'ar' => 'مقوي إشارة ستارلينك الجيل الثاني']
            ];
            $models[] = [
                'device_type_id' => $meshType->id,
                'name' => ['en' => 'Starlink Mesh Node Gen 3', 'ar' => 'مقوي إشارة ستارلينك الجيل الثالث']
            ];
        }

        if ($psuType) {
            $models[] = [
                'device_type_id' => $psuType->id,
                'name' => ['en' => '75W Power Adapter', 'ar' => 'محول طاقة 75 واط']
            ];
            $models[] = [
                'device_type_id' => $psuType->id,
                'name' => ['en' => '150W High Performance PSU', 'ar' => 'محول طاقة 150 واط عالي الأداء']
            ];
        }

        foreach ($models as $model) {
            DeviceModel::firstOrCreate(
                [
                    'device_type_id' => $model['device_type_id'],
                    'name'           => $model['name'],
                ]
            );
        }
    }
}