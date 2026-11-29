<?php

return [
    'fetched_successfully' => 'تم جلب الحركات المالية بنجاح.',
    'not_found'            => 'الحركة المالية غير موجودة.',

    'status' => [
        'pending'   => 'معلق',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغى',
    ],

    'type' => [
        'debit'  => 'مدين',
        'credit' => 'ائتمان',
    ],

    'filters' => [
        'type'           => 'نوع الحركة',
        'status'         => 'الحالة',
        'customer_id'    => 'العميل',
        'payment_way_id' => 'طريقة الدفع',
        'invoice_id'     => 'رقم الفاتورة',
        'classification_id' => 'التصنيف',
        'from_date' => 'من تاريخ',
        'to_date'   => 'إلى تاريخ'
    ],

    'attributes' => [
        'amount'            => 'مبلغ الحركة',
        'note'              => 'الملاحظات',
        'type'              => 'نوع الحركة',
        'status'            => 'حالة الحركة',
        'cancel_note'       => 'سبب/ملاحظات الإلغاء',
        'customer_id'       => 'العميل',
        'payment_way_id'    => 'طريقة الدفع',
        'invoice_id'        => 'الفاتورة',
        'classification_id' => 'التصنيف',
        'created_at'        => 'تاريخ الإنشاء',
        'updated_at'        => 'تاريخ التحديث',
    ],
];
