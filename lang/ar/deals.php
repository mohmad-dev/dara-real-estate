<?php

return [
    'enums' => [
        'payment_mode' => [
            'cash' => 'كاش',
            'installment' => 'تقسيط',
            'rent' => 'إيجار',
        ],
        'deal_status' => [
            'new' => 'جديدة',
            'negotiating' => 'تحت التفاوض',
            'agreed' => 'تم الاتفاق',
            'completed' => 'مكتملة',
            'lost' => 'ملغاة / غير مكتملة',
        ],
        'reservation_status' => [
            'active' => 'حجز نشط',
            'converted' => 'تحول لصفقة',
            'expired' => 'منتهي الصلاحية',
            'cancelled' => 'ملغي',
        ],
    ],

    'deals' => [
        'singular' => 'صفقة',
        'plural' => 'الصفقات',
        'sections' => [
            'core' => 'أطراف العقار والصفقة',
            'terms' => 'شروط السداد والسعر المتفق عليه',
        ],
        'fields' => [
            'code' => 'كود الصفقة',
            'property' => 'العقار',
            'listing' => 'العرض',
            'installment_plan' => 'خطة التقسيط',
            'customer' => 'العميل',
            'assigned_agent' => 'الوكيل المسؤول',
            'payment_mode' => 'طريقة الدفع',
            'pipeline_status' => 'مرحلة الصفقة',
            'agreed_price' => 'السعر المتفق عليه (ج.م)',
            'commission_agreement' => 'اتفاقية العمولة المطبقة',
            'total_commission' => 'إجمالي العمولة المثبتة (ج.م)',
            'lost_reason' => 'سبب الخسارة / الإلغاء',
            'notes' => 'ملاحظات الإتمام',
            'completed_at' => 'تاريخ الإتمام',
        ],
        'actions' => [
            'transition' => 'تحديث المرحلة',
            'transitioned_notice' => 'تم تحديث مرحلة الصفقة.',
            'complete' => 'إتمام الصفقة نهائياً',
            'completed_notice' => 'تم إتمام الصفقة وتحديث حالة العقار وإنشاء قيود العمولة.',
        ],
    ],

    'reservations' => [
        'singular' => 'حجز عقار',
        'plural' => 'حجوزات العقارات',
        'sections' => [
            'details' => 'بيانات الحجز والمدة',
        ],
        'fields' => [
            'property' => 'العقار',
            'deal' => 'الصفقة المرتبطة',
            'customer' => 'العميل',
            'deposit_amount' => 'مبلغ جدية الحجز (ج.م)',
            'status' => 'حالة الحجز',
            'reason' => 'سبب الحجز / الإلغاء',
            'expires_at' => 'ينتهي في',
            'released_at' => 'تاريخ التحرير',
            'created_by' => 'تم الحجز بواسطة',
        ],
        'actions' => [
            'cancel' => 'إلغاء الحجز',
            'cancelled_notice' => 'تم إلغاء الحجز وتحويل العقار لحالة بانتظار التحقق.',
        ],
        'histories' => [
            'title' => 'سجل تغيرات الحجز',
            'from_status' => 'من حالة',
            'to_status' => 'إلى حالة',
            'reason' => 'السبب',
            'changed_by' => 'بواسطة',
            'created_at' => 'التاريخ',
        ],
    ],
];
