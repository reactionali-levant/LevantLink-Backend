<?php

return [
    'serial_number_required'       => 'الرقم التسلسلي للجهاز مطلوب.',
    'serial_number_unique'         => 'الرقم التسلسلي مُستخدم مسبقاً.',
    'serial_number_already_exists' => 'الرقم التسلسلي مسجل بالفعل في النظام.',
    'model_not_found'              => 'موديل الجهاز المحدد غير موجود.',
    'warehouse_not_found'          => 'الرستاق/المستودع المحدد غير موجود.',

    'already_approved'       => 'هذا الجهاز تمت الموافقة عليه سابقاً ولا يمكن الموافقة عليه مجدداً.',
    'approval_only_pending'  => 'يمكن الموافقة على الجهاز فقط عندما تكون حالته قيد الانتظار.',
    'already_rejected'       => 'هذا الجهاز مرفوض بالفعل.',
    'rejection_only_pending' => 'يمكن رفض الجهاز فقط عندما تكون حالته قيد الانتظار.',

    'activated_successfully'       => 'تم تفعيل الجهاز بنجاح.',
    'activation_failed'            => 'حدث خطأ أثناء تفعيل الجهاز، يرجى المحاولة لاحقاً.',

    'customer_id_required'        => 'يرجى تحديد العميل.',
    'customer_id_integer'         => 'معرف العميل يجب أن يكون رقماً صحيحاً.',
    'customer_id_exists'          => 'العميل المحدد غير موجود.',

    'customer_device_id_required' => 'يرجى تحديد جهاز العميل.',
    'customer_device_id_integer'  => 'معرف جهاز العميل يجب أن يكون رقماً صحيحاً.',
    'customer_device_id_exists'   => 'جهاز العميل غير موجود أو غير مرتبط بهذا العميل.',

    'subscription_id_required'    => 'يرجى اختيار باقة الاشتراك.',
    'subscription_id_integer'     => 'معرف الاشتراك يجب أن يكون رقماً صحيحاً.',
    'subscription_id_exists'      => 'خدمة الاشتراك المحددة غير صالحة أو ليست من نوع اشتراك.',

    'order_id_required'  => 'يرجى تحديد الطلب المرتبط بالجهاز.',
    'order_id_integer'   => 'معرف الطلب يجب أن يكون رقماً صحيحاً.',
    'order_id_exists'    => 'الطلب المحدد غير موجود في النظام.',

    'device_id_required' => 'يرجى اختيار الجهاز المراد إضافته.',
    'device_id_integer'  => 'معرف الجهاز يجب أن يكون رقماً صحيحاً.',
    'device_id_exists'   => 'الجهاز المحدد غير موجود.',
    'device_id_unique'   => 'هذا الجهاز مرتبط بزبون آخر بالفعل ولا يمكن تكراره.',

    'device_model_id_required' => 'يرجى تحديد موديل الجهاز.',
    'device_model_id_integer'  => 'معرف موديل الجهاز يجب أن يكون رقماً صحيحاً.',
    'device_model_id_exists'   => 'موديل الجهاز المحدد غير موجود.',

    'serial_number_string'     => 'الرقم التسلسلي يجب أن يكون نصاً.',
    'serial_number_max'        => 'يجب ألا يتجاوز الرقم التسلسلي 100 محرف.',

    'not_found'                    => 'الجهاز غير موجود.',
    'not_found_matching'           => 'لم يتم العثور على أجهزة تطابق معايير البحث.',
    'fetched_successfully'         => 'تم جلب الأجهزة بنجاح.',
    'details_fetched_successfully' => 'تم جلب تفاصيل الجهاز بنجاح.',
    'created_successfully'         => 'تم إنشاء الجهاز بنجاح.',
    'external_created_successfully' => 'تم تسجيل الجهاز الخارجي بنجاح.',
    'updated_successfully'         => 'تم تحديث بيانات الجهاز بنجاح.',
    'approved_successfully'        => 'تمت الموافقة على الجهاز الخارجي بنجاح.',
    'rejected_successfully'        => 'تم رفض الجهاز الخارجي بنجاح.',
    'deleted_successfully'         => 'تم حذف الجهاز بنجاح.',
    'device_type_mismatch'         => 'نوع الجهاز لا يطابق نوع الجهاز المطلوب لهذا الطلب.',

    'account_assigned_successfully'   => 'تم تعيين الحساب للجهاز بنجاح.',
    'account_status_updated'          => 'تم تحديث حالة حساب الجهاز بنجاح.',
    'account_not_found'               => 'حساب الجهاز المُرتبط غير موجود.',
    'already_has_account'             => 'هذا الجهاز مرتبط بحساب نشط بالفعل.',
    'cannot_delete_has_dependencies' => 'لا يمكن حذف الجهاز لأنه مرتبط بأجهزة عملاء سابقة.',

    'cannot_delete_sold_device'       => 'لا يمكن حذف جهاز تم بيعه بالفعل.',
    'cannot_update_disposed_device'   => 'لا يمكن تعديل بيانات جهاز تم التخلص منه.',

    'expiry_required'             => 'يرجى تحديد تاريخ انتهاء الحساب/الاشتراك.',
    'expiry_date'                 => 'تاريخ الانتهاء يجب أن يكون تاريخاً صالحة.',
    'expiry_after_or_equal'       => 'تاريخ الانتهاء يجب أن يكون تاريخ اليوم أو تاريخ مستقبلي.',

    'join_date_date'              => 'تاريخ الانضمام يجب أن يكون تاريخاً صالحة.',
    'join_date_before_or_equal'   => 'تاريخ الانضمام يجب أن يكون قبل أو يساوي تاريخ الانتهاء.',

    'device_ids_required' => 'يرجى اختيار الأجهزة المراد إضافتها.',
    'device_ids_array'    => 'قائمة الأجهزة يجب أن تكون مصفوفة.',
    'device_ids_min'      => 'يجب اختيار جهاز واحد على الأقل.',

    'device_id_distinct'  => 'توجد أجهزة مكررة ضمن القائمة المدخلة.',

    'devices_required'          => 'يرجى إدخال قائمة الأجهزة المراد إضافتها.',
    'devices_array'             => 'قائمة الأجهزة يجب أن تكون مصفوفة.',
    'devices_min'               => 'يجب إضافة جهاز واحد على الأقل.',

    'serial_number_distinct'   => 'توجد أرقام تسلسلية مكررة ضمن الأجهزة المدخلة.',

    'warehouse_id_required'    => 'يرجى تحديد المستودع/المخزن.',
    'warehouse_id_integer'     => 'معرف المستودع يجب أن يكون رقماً صحيحاً.',
    'warehouse_id_exists'      => 'المستودع المحدد غير موجود.',

    'price_required'           => 'سعر الجهاز مطلوب.',
    'price_numeric'            => 'السعر يجب أن يكون قيمة رقمية.',
    'price_min'                => 'السعر لا يمكن أن يكون أصغر من 0.',

    'status_enum'              => 'حالة الجهاز غير صالحة.',

    'name_required'           => 'يرجى إدخال اسم موديل الجهاز.',
    'name_array'              => 'اسم موديل الجهاز يجب أن يكون هيكلاً متعدداً للغات.',

    'name_ar_required'        => 'الاسم باللغة العربية مطلوب.',
    'name_ar_string'          => 'الاسم بالعربية يجب أن يكون نصاً.',
    'name_ar_max'             => 'الاسم بالعربية يجب ألا يتجاوز 255 حرفاً.',

    'name_en_string'          => 'الاسم بالإنكليزية يجب أن يكون نصاً.',
    'name_en_max'             => 'الاسم بالإنكليزية يجب ألا يتجاوز 255 حرفاً.',

    'device_type_id_required' => 'يرجى تحديد نوع الجهاز (Device Type).',
    'device_type_id_integer'  => 'معرف نوع الجهاز يجب أن يكون رقماً صحيحاً.',
    'device_type_id_exists'   => 'نوع الجهاز المحدد غير موجود.',

    'status' => [
        'available' => 'متوفر',
        'sold'      => 'تم البيع',
        'disposed'  => 'مُتلف',
        'approved'  => 'مقبول',
        'rejected'  => 'مرفوض',
        'reserved'  => 'محجوز',
    ],

    'filters' => [
        'serial_number'          => 'الرقم التسلسلي',
        'name'            => 'اسم موديل الجهاز',
        'device_model_id' => 'موديل الجهاز',
        'warehouse_id'    => 'المستودع',
        'status'          => 'الحالة',
        'with_accounts'   => 'تضمين الحسابات',
    ],

    'attributes' => [
        'device_model_id' => 'موديل الجهاز',
        'warehouse_id'    => 'المستودع',
        'created_by_id'   => 'أنشئ بواسطة',
        'serial_number'   => 'الرقم التسلسلي',
        'status'          => 'الحالة',
        'price'           => 'السعر',
        'created_at'      => 'تاريخ الإنشاء',
        'updated_at'      => 'تاريخ التحديث',
    ],
];
