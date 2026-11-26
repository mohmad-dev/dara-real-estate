<?php

return [
    'mail' => [
        'greeting' => 'مرحباً،',
        'salutation' => 'منصة السمسرة العقارية',
    ],
    'inquiry_received' => [
        'subject' => 'استفسار جديد من عميل (:type)',
        'title' => 'تم استلام استفسار جديد (:type)',
        'body' => 'العميل: :customer — العقار: :property. يرجى المتابعة من لوحة العملاء.',
        'no_property' => 'استفسار عام',
    ],
    'viewing_scheduled' => [
        'subject' => 'تم جدولة معاينة للعقار :property',
        'title' => 'موعد معاينة مجدول — :property',
        'body' => 'العميل: :customer — الموعد: :scheduled_at.',
    ],
    'deal_created' => [
        'subject' => 'صفقة جديدة :code للعقار :property',
        'title' => 'تم إنشاء صفقة جديدة (:code)',
        'body' => 'العقار: :property — العميل: :customer.',
    ],
    'listing_price_updated' => [
        'subject' => 'تحديث سعر إعلان العقار :property',
        'title' => 'تم تحديث سعر الإعلان (:property)',
        'body' => 'نوع العرض: :offer_type — من :previous_price ج.م إلى :new_price ج.م.',
    ],
    'owner_request_submitted' => [
        'subject' => 'طلب مالك جديد (:tracking_code)',
        'title' => 'تم تقديم طلب مالك جديد — :tracking_code',
        'body' => 'نوع الطلب: :type — العقار: :property.',
    ],
    'follow_up_due' => [
        'subject' => 'تذكير متابعة عميل: :customer',
        'title' => 'موعد متابعة مستحق للعميل :customer',
        'body' => 'القناة: :channel — الموعد: :due_at — الملخص: :summary',
    ],
    'verification_due' => [
        'subject' => 'تذكير تحقق دوري (٣٠ يوماً): :property',
        'title' => 'مطلوب تأكيد توافر العقار :property',
        'body' => 'العقار (:title) بحالة (:availability) وتجاوز موعد التحقق الدوري (:due_at). يبقى الإعلان منشوراً ولا يتم إخفاؤه تلقائياً حتى يتم التحقق.',
        'no_due_date' => 'لم يُسجَّل تحقق سابق',
    ],
    'buyer_listing_match' => [
        'subject' => 'ترشيح عقار مطابق للعميل :customer (:property)',
        'title' => 'تطابق جديد :property مع عميلك (نسبة :score%)',
        'body' => 'العميل: :customer — العقار: :title بسعر :price ج.م — السبب: :reason.',
        'reasons' => [
            'published' => 'نشر وحدة جديدة مطابقة',
            'price_drop' => 'تخفيض سعر الوحدة لتناسب الميزانية',
        ],
    ],
];
