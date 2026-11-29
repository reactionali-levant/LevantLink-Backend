<?php

namespace Database\Seeders;

use App\Enums\CustomerTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Region\Area;
use App\Models\User\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $areaIds = Area::pluck('id', null)->toArray();
        if (empty($areaIds)) {
            $this->command->warn('⚠️ لم يتم العثور على مناطق في الداتا بيز! يرجى تشغيل AreaSeeder أولاً.');
            return;
        }

        $customers = [
            [
                'classification_id' => 1,
                'full_name' => 'شركة النور للحلول البرمجية',
                'email'     => 'info@alnoor-tech.com',
                'mobile'    => '+963911111111',
                'address'   => 'شارع المزة الرئيسي',
                'type'      => CustomerTypeEnum::COMPANY->value,
            ],
            [
                'classification_id' => 2,
                'full_name' => 'المؤسسة العامة للاتصالات',
                'email'     => 'contact@telecom.gov.sy',
                'mobile'    => '+963933333333',
                'address'   => 'ساحة الحجاز',
                'type'      => CustomerTypeEnum::GOVERNMENT_AGENCY->value,
            ],
            [
                'classification_id' => 3,
                'full_name' => 'أحمد السوري',
                'email'     => 'ahmed.souri@gmail.com',
                'mobile'    => '+963922222222',
                'address'   => 'كفرسوسة',
                'type'      => CustomerTypeEnum::PERSON->value,
            ],
            [
                'classification_id' => 4,
                'full_name' => 'مجموعة الشهباء للتجارة',
                'email'     => 'sales@alshahbaa-trade.com',
                'mobile'    => '+963944444444',
                'address'   => 'حي الفرقان',
                'type'      => CustomerTypeEnum::COMPANY->value,
            ],
            [
                'classification_id' => 5,
                'full_name' => 'محمود الخالد',
                'email'     => 'm.khaled@hotmail.com',
                'mobile'    => '+963955555555',
                'address'   => 'شارع الحمراء',
                'type'      => CustomerTypeEnum::PERSON->value,
            ],
        ];

        foreach ($customers as $customerData) {
            $customer = Customer::updateOrCreate(
                ['email' => $customerData['email']],
                array_merge($customerData, [
                    'area_id'           => $areaIds[array_rand($areaIds)],
                    'email_verified_at' => now(),
                ])
            );
        }
    }
}
