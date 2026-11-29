<?php

return [
    'agency_type_immutable' => 'لا يمكن تغيير نوع السجل إلى جهة حكومية أو العكس بعد التسجيل.',
    'agency_classification_immutable' => 'لا يمكن تغيير تصنيف الجهة الحكومية بعد التسجيل.',
    'fetched_successfully' => 'تم جلب العملاء بنجاح.',
    'details_fetched' => 'تم جلب تفاصيل العميل بنجاح.',
    'created_successfully' => 'تم إضافة العميل بنجاح.',
    'registered_successfully' => 'تم تسجيل العميل بنجاح.',
    'updated_successfully' => 'تم تحديث بيانات العميل بنجاح.',
    'deleted_successfully' => 'تم حذف العميل بنجاح.',
    'not_found' => 'لم يتم العثور على أي عميل يطابق الشروط.',

    'failed_to_create' => 'فشل في إنشاء العميل.',
    'cannot_delete_has_devices' => 'لا يمكن حذف العميل لوجود أجهزة مسجلة مرتبطة به.',
    'cannot_delete_has_services' => 'لا يمكن حذف العميل لوجود خدمات نشطة مرتبطة به.',
    'email_already_exists' => 'البريد الإلكتروني مُسجل مسبقاً لعميل آخر.',
    'mobile_already_exists' => 'رقم الموبايل مُسجل مسبقاً لعميل آخر.',

    'types_fetched_successfully' => 'تم جلب أنواع العملاء بنجاح',

    'recharge_note' => 'تعبئة رصيد للزبون: :full_name',

    'full_name_required' => 'يرجى إدخال الاسم الكامل.',
    'full_name_string' => 'الاسم الكامل يجب أن يكون نصاً.',
    'full_name_max' => 'يجب ألا يتجاوز الاسم الكامل 255 حرفاً.',

    'email_required' => 'يرجى إدخال البريد الإلكتروني.',
    'email_invalid' => 'صيغة البريد الإلكتروني غير صالحة.',
    'email_max' => 'يجب ألا يتجاوز البريد الإلكتروني 255 حرفاً.',
    'email_unique' => 'البريد الإلكتروني مستخدم بالفعل.',

    'mobile_required' => 'يرجى إدخال رقم الهاتف المحمول.',
    'mobile_string' => 'رقم الهاتف يجب أن يكون نصاً.',
    'mobile_max' => 'يجب ألا يتجاوز رقم الهاتف 20 حرفاً.',
    'mobile_unique' => 'رقم الهاتف مستخدم بالفعل.',

    'area_id_required' => 'يرجى اختيار المنطقة.',
    'area_id_integer' => 'معرف المنطقة يجب أن يكون رقماً.',
    'area_id_exists' => 'المنطقة المحددة غير موجودة.',

    'address_required' => 'يرجى إدخال العنوان.',
    'address_string' => 'العنوان يجب أن يكون نصاً.',
    'address_max' => 'يجب ألا يتجاوز العنوان 500 حرف.',

    'device_required' => 'يرجى تحديد خيار الجهاز.',
    'device_invalid' => 'خيار الجهاز المحدد غير صالح.',
    'purchases_quantity_required' => 'يجب تحديد عدد الأجهزة المطلوبة.',
    'purchases_quantity_min' => 'يجب أن يكون عدد الأجهزة المطلوبة واحد على الأقل.',

    'type_required' => 'يرجى تحديد نوع العميل.',
    'type_invalid' => 'نوع العميل المحدد غير صالحة قيمته.',

    'classification_id_required' => 'يرجى اختيار تصنيف للعملاء من نوع جهة حكومية.',
    'classification_id_integer' => 'معرف التصنيف يجب أن يكون رقماً.',
    'classification_id_exists' => 'التصنيف المحدد غير موجود.',

    'cannot_recharge_government_agency' => 'لا يمكن شحن وكالة حكومية',

    'type' => [
        'government_agency' => 'جهة حكومية',
        'person' => 'فرد',
        'company' => 'شركة',
    ],

    'filters' => [
        'full_name' => 'الاسم الكامل',
        'email' => 'البريد الإلكتروني',
        'mobile' => 'الموبايل',
        'area_id' => 'المنطقة',
        'type' => 'النوع',
        'classification_id' => 'التصنيف',
    ],

    'attributes' => [
        'full_name'         => 'الاسم الكامل',
        'email'             => 'البريد الإلكتروني',
        'mobile'            => 'رقم الموبايل',
        'address'           => 'العنوان',
        'area_id'           => 'المنطقة',
        'type'              => 'نوع العميل',
        'classification_id' => 'التصنيف',
        'balance'           => 'الرصيد',
        'created_at'        => 'تاريخ الإنشاء',
        'updated_at'        => 'تاريخ التحديث',
    ],
];
