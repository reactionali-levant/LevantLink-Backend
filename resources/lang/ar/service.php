<?php

return [
    'not_found'            => 'لم يتم العثور على أي خدمة تطابق الشروط.',
    'fetched_successfully' => 'تم جلب الخدمات بنجاح.',
    'details_fetched'      => 'تم جلب تفاصيل الخدمة بنجاح.',
    'created_successfully' => 'تم إنشاء الخدمة بنجاح.',
    'updated_successfully' => 'تم تحديث بيانات الخدمة بنجاح.',
    'deleted_successfully' => 'تم حذف الخدمة بنجاح.',
    'change_fee_not_allowed_for_system_service' => 'لا يمكن إدخال رسوم تغيير لخدمات النظام',
    'cannot_delete_system' => 'لا يمكن حذف خدمات النظام.',

    'type' => [
        'subscription' => 'اشتراك',
        'system'       => 'النظام',
    ],

    'system' => [
        'add_old_device'  => 'إضافة جهاز قديم',
        'termination'     => 'إلغاء جهاز',
        'suspend'         => 'إيقاف مؤقت',
        'reactivation'    => 'إعادة التفعيل',
        'installation'    => 'تركيب جهاز',
        'activate_device' => 'تفعيل جهاز',
        'days_difference' => 'فرق الأيام',
    ],

    'filters' => [
        'search' => 'بحث',
        'name'      => 'اسم الخدمة',
        'type'      => 'نوع الخدمة',
        'min_price' => 'الحد الأدنى للسعر',
        'max_price' => 'الحد الأقصى للسعر',
    ],


    'attributes' => [
        'name'               => 'اسم الخدمة',
        'name.ar'            => 'اسم الخدمة بالعربية',
        'name.en'            => 'اسم الخدمة بالإنكليزية',
        'price'              => 'السعر الأساسي',
        'registration_price' => 'سعر التسجيل',
        'upgrade_fee'        => 'رسوم الترقية',
        'downgrade_fee'      => 'رسوم التخفيض',
        'change_fee'         => 'رسوم التغيير',
        'type'               => 'نوع الخدمة',
        'created_at'         => 'تاريخ الإنشاء',
        'updated_at'         => 'تاريخ التحديث',
    ],
];
