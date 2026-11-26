<?php

return [
    'enums' => [
        'viewing_status' => [
            'scheduled' => 'مجدولة',
            'confirmed' => 'مؤكدة',
            'completed' => 'مكتملة',
            'cancelled' => 'ملغاة',
            'no_show' => 'لم يحضر العميل',
        ],
    ],

    'viewings' => [
        'singular' => 'معاينة',
        'plural' => 'المعاينات',
        'sections' => [
            'details' => 'تفاصيل موعد المعاينة',
        ],
        'fields' => [
            'property' => 'العقار',
            'listing' => 'العرض',
            'customer' => 'العميل',
            'inquiry' => 'الاستفسار المرتبط',
            'agent' => 'الوكيل المنفذ',
            'scheduled_at' => 'موعد المعاينة',
            'rescheduled_from' => 'الموعد السابق',
            'status' => 'حالة المعاينة',
            'customer_feedback' => 'انطباع العميل',
            'agent_notes' => 'ملاحظات الوكيل',
            'completed_at' => 'تاريخ الإتمام',
        ],
        'actions' => [
            'reschedule' => 'إعادة جدولة',
            'rescheduled_notice' => 'تم تحديث موعد المعاينة بنجاح.',
            'update_status' => 'تحديث الحالة',
            'status_updated_notice' => 'تم تحديث حالة المعاينة.',
        ],
    ],
];
