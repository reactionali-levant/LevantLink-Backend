<?php

namespace Database\Seeders;

use App\Models\Department\Department;
use App\Models\Ticket\TicketCategory;
use App\Models\Ticket\TicketSubCategory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TicketCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departmentId = Department::first()?->id ?? 1;

        $categories = [
            [
                'name' => ['ar' => 'مشاكل تقنية', 'en' => 'Technical Issues'],
                'sub_categories' => [
                    ['ar' => 'انقطاع الخدمة', 'en' => 'Service Outage'],
                    ['ar' => 'بطء الاتصال', 'en' => 'Slow Connection'],
                    ['ar' => 'عطل في الجهاز', 'en' => 'Hardware Failure'],
                ],
            ],
            [
                'name' => ['ar' => 'الفواتير والاشتراكات', 'en' => 'Billing & Subscriptions'],
                'sub_categories' => [
                    ['ar' => 'استفسار عن فاتورة', 'en' => 'Invoice Query'],
                    ['ar' => 'تعديل اشتراك', 'en' => 'Subscription Change'],
                    ['ar' => 'مشكلة في الدفع', 'en' => 'Payment Issue'],
                ],
            ],
            [
                'name' => ['ar' => 'خدمة العملاء', 'en' => 'Customer Support'],
                'sub_categories' => [
                    ['ar' => 'طلب تركيب جديد', 'en' => 'New Installation Request'],
                    ['ar' => 'شكوى عامة', 'en' => 'General Complaint'],
                ],
            ],
        ];

        foreach ($categories as $catData) {
            $category = TicketCategory::create([
                'department_id' => $departmentId,
                'name'          => $catData['name'],
            ]);

            foreach ($catData['sub_categories'] as $subCatName) {
                TicketSubCategory::create([
                    'category_id' => $category->id,
                    'name'        => $subCatName,
                ]);
            }
        }
    }
}
