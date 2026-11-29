<?php

return [
    'not_found'                      => 'الفاتورة غير موجودة.',
    'fetched_successfully'           => 'تم جلب الفواتير بنجاح.',
    'details_fetched'                => 'تم جلب تفاصيل الفاتورة بنجاح.',
    'no_invoices_for_customer'       => 'لا توجد فواتير لهذا العميل.',
    'customer_invoices_fetched'      => 'تم جلب فواتير العميل بنجاح.',
    'no_transactions_for_customer'   => 'لا توجد عمليات مالية لهذا العميل.',
    'customer_transactions_fetched'  => 'تم جلب العمليات المالية للعميل بنجاح.',
    'paid_successfully'              => 'تم دفع الفاتورة بنجاح.',

    'already_paid'                   => 'هذه الفاتورة مدفوعة بالفعل.',
    'cannot_pay_not_due_invoice'          => 'لا يمكن دفع الفاتورة لأنها لم تصبح مستحقة.',
    'customer_not_found'             => 'العميل غير موجود.',
    'classification_not_found'       => 'التصنيف غير موجود.',
    'payment_note'                   => 'سداد الفاتورة رقم #:id',

    'no_invoices_found' => 'لم يتم العثور على فواتير خاصة بالحساب',

    'invoice_id_required'               => 'يرجى تحديد الفاتورة المراد دفعها.',
    'invoice_id_integer'                => 'معرف الفاتورة يجب أن يكون رقماً.',
    'invoice_not_found_or_already_paid' => 'الفاتورة المحددة غير موجودة أو تم دفعها مسبقاً.',
    'payment_way_required'              => 'يرجى اختيار طريقة الدفع.',
    'payment_way_integer'               => 'معرف طريقة الدفع يجب أن يكون رقماً.',
    'payment_way_invalid'               => 'طريقة الدفع المحددة غير صالحة.',
    'note_max_550'                      => 'يجب ألا تتجاوز الملاحظة 550 حرفاً.',
    'cancel_note_max_550'               => 'يجب ألا تتجاوز ملاحظة الإلغاء 550 حرفاً.',
    'real_total_numeric'                => 'المبلغ الإجمالي الصافي يجب أن يكون رقماً.',
    'real_total_min'                    => 'المبلغ الإجمالي الصافي يجب ألا يكون بالسالب.',

    'insufficient_funds' => 'الرصيد في التصنيف غير كافٍ.',
    'insufficient_customer_balance' => 'رصيد العميل غير كافٍ لإتمام عملية دفع الفاتورة.',
    'can_not_pay_government' => 'لا يمكن دفع فواتير التصنيف الحكومية مباشرة.',
    'child_invoice_must_be_government_agency' => 'يمكن دفع الفواتير الفرعية فقط لعملاء الجهات الحكومية.',
    'discount_exceeds_total' => 'الخصم يتجاوز المبلغ الإجمالي',
    'cannot_discount_paid_or_cancelled' => 'لا يمكن إضافة خصم لفاتورة مدفوعة أو ملغاة.',
    'discount_added_successfully' => 'تمت إضافة الخصم بنجاح',
    'cannot_pay_not_pending' => 'لا يمكنك دفع فاتورة ليست قيد الانتظار',
    'percentage_discount_exceeds_limit' => 'نسبة الخصم تتجاوز الحد',
    'failed_archived_file' => 'فشل إنشاء ملف الأرشيف.',
    'imported_successfully' => 'تم استيراد ومطابقة الفواتير بنجاح',
    'paid_invoice_status_not_available' => 'حالة الفاتورة المدفوعة غير متوفرة في النظام',

    'discount_type' => [
        'percentage'   => 'نسبة مئوية',
        'fixed_amount' => 'مبلغ ثابت',
    ],

    'status' => [
        'pending'   => 'قيد الانتظار',
        'cancelled' => 'ملغاة',
        'paid'      => 'مدفوعة',
    ],

    'type' => [
        'order_invoice'   => 'فاتورة طلب',
        'monthly_invoice' => 'فاتورة شهرية',
    ],

    'filters' => [
        'parent_id'     => 'معرف الأب',
        'id'            => 'معرف الفاتورة',
        'customer_name' => 'اسم العميل',
        'classification_id' => 'معرف التصنيف',
        'is_paid'           => 'حالة الدفع',
        'paid'              => 'مدفوعة',
        'unpaid'            => 'غير مدفوعة',
        'invoice_type_id'   => 'نوع الفاتورة',
        'invoice_status_id' => 'حالة الفاتورة',
    ],

    'attributes' => [
        'customer_id'       => 'العميل',
        'classification_id' => 'التصنيف',
        'parent_id'         => 'الفاتورة الرئيسية',
        'device_account_id' => 'حساب الجهاز',
        'invoice_type_id'   => 'نوع الفاتورة',
        'invoice_status_id' => 'حالة الفاتورة',
        'total'             => 'المبلغ الإجمالي',
        'real_total'        => 'المبلغ الإجمالي الصافي',
        'due_at'            => 'تاريخ الاستحقاق',
        'discount_type'     => 'نوع الخصم',
        'discount'          => 'قيمة الخصم',
        'paid_at'           => 'تاريخ الدفع',
        'paid_by_id'        => 'قام بالدفع',
        'note'              => 'الملاحظة',
        'created_at'        => 'تاريخ الإنشاء',
        'updated_at'        => 'تاريخ التحديث',
    ],
];
