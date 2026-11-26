<?php

return [
    'enums' => [
        'contact_channel' => [
            'phone' => 'اتصال هاتفي',
            'whatsapp' => 'واتساب',
        ],
        'customer_source' => [
            'website_viewing' => 'طلب معاينة من الموقع',
            'website_callback' => 'طلب معاودة اتصال',
            'whatsapp' => 'واتساب',
            'referral' => 'ترشيح / إحالة',
            'walk_in' => 'حضور مباشر للمكتب',
        ],
        'customer_status' => [
            'new' => 'جديد',
            'contacted' => 'تم التواصل',
            'qualified' => 'مؤهل',
            'active' => 'نشط',
            'archived' => 'مؤرشف',
        ],
        'inquiry_type' => [
            'viewing_request' => 'طلب معاينة',
            'callback_request' => 'طلب معاودة اتصال',
            'general' => 'استفسار عام',
        ],
        'inquiry_status' => [
            'new' => 'جديد',
            'assigned' => 'مُحال لوكيل',
            'contacted' => 'تم التواصل',
            'converted_to_viewing' => 'تم التحويل لمعاينة',
            'closed' => 'مغلق',
        ],
        'consent_purpose' => [
            'contact_request' => 'موافقة التواصل والرد',
            'marketing' => 'موافقة الإشعارات التسويقية',
            'owner_submission' => 'موافقة طرح العقار',
        ],
        'interaction_channel' => [
            'call' => 'مكالمة هاتفية',
            'whatsapp' => 'واتساب',
            'viewing' => 'معاينة',
            'meeting' => 'اجتماع',
        ],
    ],

    'customers' => [
        'singular' => 'عميل',
        'plural' => 'العملاء',
        'sections' => [
            'identity' => 'بيانات العميل والتواصل',
            'preferences' => 'التفضيلات والميزانية',
            'pipeline' => 'التوجيه والمتابعة',
        ],
        'fields' => [
            'name' => 'اسم العميل',
            'phone' => 'رقم الهاتف',
            'masked_phone' => 'الهاتف المقنّع',
            'preferred_contact_channel' => 'قناة التواصل المفضلة',
            'source' => 'مصدر العميل',
            'status' => 'الحالة',
            'assigned_agent' => 'الوكيل المسؤول',
            'budget_min' => 'الحد الأدنى للميزانية (ج.م)',
            'budget_max' => 'الحد الأقصى للميزانية (ج.م)',
            'preferred_locations' => 'المناطق المفضلة',
            'desired_categories' => 'أنواع العقارات المطلوبة',
            'requirements_notes' => 'ملاحظات ومتطلبات العميل',
            'created_at' => 'تاريخ التسجيل',
            'reveal_reason' => 'سبب إظهار الرقم (للتدقيق)',
            'export_reason' => 'سبب التصدير (للتدقيق)',
            'include_unmasked_phones' => 'تضمين أرقام الهواتف الكاملة في التصدير',
        ],
        'actions' => [
            'reveal_phone' => 'إظهار الهاتف',
            'revealed_phone_title' => 'رقم هاتف العميل',
            'rate_limit_exceeded' => 'تم تجاوز الحد المسموح لكشف أرقام الهواتف في الدقيقة.',
            'log_interaction' => 'تسجيل متابعة',
            'interaction_logged' => 'تم تسجيل التفاعل وتحديث حالة المتابعة.',
            'assign' => 'تعيين / نقل لوكيل',
            'assigned_notice' => 'تم تحديث الوكيل المسؤول عن العميل.',
            'export_csv' => 'تصدير CSV',
        ],
    ],

    'interactions' => [
        'singular' => 'تفاعل',
        'plural' => 'سجل التفاعلات والمتابعة',
        'fields' => [
            'channel' => 'القناة',
            'summary' => 'ملخص التفاعل',
            'next_follow_up_at' => 'موعد المتابعة القادم',
            'follow_up_completed_at' => 'تم الإغلاق في',
            'user' => 'الموظف',
            'created_at' => 'تاريخ التسجيل',
        ],
        'actions' => [
            'complete_follow_up' => 'إتمام المتابعة',
            'follow_up_completed' => 'تم تعليم المتابعة كمكتملة.',
        ],
    ],

    'inquiries' => [
        'singular' => 'استفسار عميل',
        'plural' => 'استفسارات العملاء',
        'sections' => [
            'customer' => 'بيانات العميل والموافقة',
            'details' => 'تفاصيل الاستفسار والعقار',
        ],
        'fields' => [
            'customer_name' => 'اسم العميل',
            'customer_phone' => 'هاتف العميل',
            'masked_phone' => 'الهاتف المقنّع',
            'property' => 'العقار',
            'listing' => 'العرض',
            'inquiry_type' => 'نوع الاستفسار',
            'status' => 'حالة الاستفسار',
            'preferred_date' => 'التاريخ المفضل',
            'message' => 'الرسالة / التفاصيل',
            'assigned_agent' => 'الوكيل المسؤول',
            'closed_reason' => 'سبب الإغلاق',
            'contact_consent' => 'موافقة العميل على التواصل',
            'marketing_consent' => 'موافقة التسويق',
            'created_at' => 'تاريخ الاستلام',
        ],
        'actions' => [
            'update_status' => 'تحديث الحالة / الإسناد',
            'status_updated' => 'تم تحديث حالة الاستفسار.',
        ],
    ],
];
