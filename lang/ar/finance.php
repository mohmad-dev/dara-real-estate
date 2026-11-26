<?php

return [
    'enums' => [
        'entry_type' => [
            'commission_receivable' => 'عمولة مستحقة للمكتب',
            'agent_commission_payable' => 'عمولة وكيل مستحقة الدفع',
            'broker_commission_payable' => 'عمولة وسيط خارجي مستحقة',
            'promotion_fee' => 'رسوم ترويج وإعلان',
            'photography_fee' => 'رسوم تصوير',
            'marketing_expense' => 'مصروف تسويق',
            'operating_expense' => 'مصروف تشغيل',
        ],
        'direction' => [
            'inflow' => 'وارد (إيراد)',
            'outflow' => 'صادر (التزام/مصروف)',
        ],
        'party_type' => [
            'customer' => 'عميل',
            'owner' => 'مالك',
            'user' => 'وكيل داخلي',
            'external_broker' => 'وسيط خارجي',
            'vendor' => 'مورد / جهة خارجية',
        ],
        'entry_status' => [
            'pending' => 'معلق',
            'partially_paid' => 'مدفوع جزئياً',
            'paid' => 'مسدد بالكامل',
            'void' => 'ملغي (Void)',
        ],
        'payment_method' => [
            'cash' => 'نقدي (كاش)',
            'bank_transfer' => 'تحويل بنكي',
            'instapay' => 'إنستاباي (InstaPay)',
            'vodafone_cash' => 'فودافون كاش',
            'cheque' => 'شيك',
        ],
    ],

    'ledger' => [
        'singular' => 'قيد مالي',
        'plural' => 'دفتر القيود والعمولات',
        'sections' => [
            'details' => 'تفاصيل القيد المالي',
            'amounts' => 'القيمة وتاريخ الاستحقاق',
        ],
        'fields' => [
            'deal' => 'الصفقة',
            'property' => 'العقار',
            'entry_type' => 'نوع القيد',
            'direction' => 'الاتجاه',
            'party_type' => 'نوع الطرف',
            'party_id' => 'الطرف',
            'description' => 'البيان / الوصف',
            'total_amount' => 'إجمالي المبلغ (ج.م)',
            'paid_amount' => 'المدفوع (ج.م)',
            'outstanding_amount' => 'المتبقي (ج.م)',
            'status' => 'الحالة',
            'due_date' => 'تاريخ الاستحقاق',
        ],
        'actions' => [
            'record_payment' => 'تسجيل دفعة',
            'payment_recorded_notice' => 'تم تسجيل الدفعة وتحديث الرصيد المتبقي.',
            'void' => 'إلغاء القيد (Void)',
            'voided_notice' => 'تم إلغاء القيد المالي.',
        ],
    ],

    'payments' => [
        'title' => 'سجل المدفوعات والمقبوضات',
        'amount' => 'المبلغ (ج.م)',
        'payment_method' => 'وسيلة الدفع',
        'reference_number' => 'الرقم المرجعي',
        'paid_at' => 'تاريخ السداد',
        'recorded_by' => 'المسجّل',
        'notes' => 'ملاحظات',
    ],
];
