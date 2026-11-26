<?php

return [
    'resource' => [
        'singular' => 'مستخدم',
        'plural' => 'المستخدمون',
    ],
    'fields' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'role' => 'الدور',
        'phone' => 'رقم الهاتف',
        'phone_masked' => 'الهاتف',
        'status' => 'الحالة',
        'suspension_reason' => 'سبب التعليق',
        'suspended_at' => 'تاريخ التعليق',
        'last_login_at' => 'آخر تسجيل دخول',
        'created_at' => 'تاريخ الإنشاء',
    ],
    'roles' => [
        'admin' => 'مدير النظام',
        'manager' => 'مدير العمليات',
        'finance' => 'المالية',
        'agent' => 'موظف مبيعات',
    ],
    'statuses' => [
        'active' => 'نشط',
        'suspended' => 'معلّق',
    ],
    'actions' => [
        'suspend' => 'تعليق الحساب',
        'reactivate' => 'إعادة التفعيل',
        'suspend_heading' => 'تعليق حساب المستخدم',
        'suspend_description' => 'سيتم إنهاء جميع جلساته فورًا وسحب صلاحياته المباشرة.',
        'reactivate_heading' => 'إعادة تفعيل الحساب',
    ],
    'messages' => [
        'account_suspended' => 'تم تعليق هذا الحساب. يرجى التواصل مع الإدارة.',
        'suspended_success' => 'تم تعليق الحساب بنجاح.',
        'reactivated_success' => 'تمت إعادة تفعيل الحساب.',
        'cannot_suspend_self' => 'لا يمكنك تعليق حسابك الشخصي.',
        'phone_hint' => 'اتركه فارغًا للإبقاء على الرقم الحالي.',
    ],
];
