<?php

namespace Database\Seeders;

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Actions\LogCustomerInteractionAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Data\LogCustomerInteractionData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Deals\Actions\CompleteDealAction;
use App\Domains\Deals\Actions\CreateDealAction;
use App\Domains\Deals\Actions\ReservePropertyAction;
use App\Domains\Deals\Actions\TransitionDealStatusAction;
use App\Domains\Deals\Data\CompleteDealData;
use App\Domains\Deals\Data\CreateDealData;
use App\Domains\Deals\Data\ReservePropertyData;
use App\Domains\Deals\Data\TransitionDealStatusData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Finance\Actions\CreateLedgerEntryAction;
use App\Domains\Finance\Actions\RecordPaymentAction;
use App\Domains\Finance\Data\CreateLedgerEntryData;
use App\Domains\Finance\Data\RecordPaymentData;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\PaymentMethod;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Actions\SaveExternalBrokerAction;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\CreateProjectAction;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveInstallmentPlanAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\SubmitPublicOwnerPropertyAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\CreateProjectData;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveInstallmentPlanData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\SubmitPublicOwnerPropertyData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\InstallmentFrequency;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Actions\CreateUserAction;
use App\Domains\Users\Data\CreateUserData;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Viewings\Actions\ScheduleViewingAction;
use App\Domains\Viewings\Actions\UpdateViewingStatusAction;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Domains\Viewings\Data\UpdateViewingStatusData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DemoBrokerageSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);

        if (Property::query()->exists()) {
            $this->command?->info('Demo data already present; skipping DemoBrokerageSeeder.');

            return;
        }

        /** @var User $admin */
        $admin = User::query()->whereHas('roles', static fn ($q) => $q->where('name', UserRole::Admin->value))->firstOrFail();

        $manager = $this->findOrCreateStaff('سارة المنشاوي (مدير)', 'manager@brokerage.test', UserRole::Manager, '01010000001', $admin);
        $finance = $this->findOrCreateStaff('حسام الدين فؤاد (مالية)', 'finance@brokerage.test', UserRole::Finance, '01010000002', $admin);
        $agent1 = $this->findOrCreateStaff('أحمد طارق (وكيل أول)', 'agent1@brokerage.test', UserRole::Agent, '01010000003', $admin);
        $agent2 = $this->findOrCreateStaff('منة الله عادل (وكيل ثانٍ)', 'agent2@brokerage.test', UserRole::Agent, '01010000004', $admin);

        // Owners & External Broker
        $owner1 = app(UpsertOwnerAction::class)->execute(new UpsertOwnerData('م. خالد عبد الفتاح', '01022000001', OwnerType::Individual, assignedAgentId: $agent1->id), $manager);
        $owner2 = app(UpsertOwnerAction::class)->execute(new UpsertOwnerData('شركة الواحة للتطوير', '01022000002', OwnerType::Company, assignedAgentId: $agent2->id), $manager);
        $owner3 = app(UpsertOwnerAction::class)->execute(new UpsertOwnerData('أ. نادية عبد الحميد', '01022000003', OwnerType::Individual, assignedAgentId: $agent1->id), $manager);

        $broker = app(SaveExternalBrokerAction::class)->execute(new SaveExternalBrokerData('كريم صبحي', '01122000009', 'مكتب النيل للوساطة'), $manager);

        // Commission Agreements
        app(CreateCommissionAgreementVersionAction::class)->execute(
            new CreateCommissionAgreementData(AgreementPartyType::Owner, $owner1->id, AgreementOfferType::Sale, CommissionCalculationType::Percentage, '2.5000', '2026-01-01', agentSplitPercent: '30.00'),
            $finance,
        );
        app(CreateCommissionAgreementVersionAction::class)->execute(
            new CreateCommissionAgreementData(AgreementPartyType::Owner, $owner3->id, AgreementOfferType::Rent, CommissionCalculationType::RentMonths, '1.0000', '2026-01-01', agentSplitPercent: '35.00'),
            $finance,
        );
        app(CreateCommissionAgreementVersionAction::class)->execute(
            new CreateCommissionAgreementData(AgreementPartyType::ExternalBroker, $broker->id, AgreementOfferType::Sale, CommissionCalculationType::Fixed, '15000.0000', '2026-01-01'),
            $finance,
        );

        // Beni Suef Locations & Projects
        $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
        $newBs = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();
        $corniche = Location::query()->where('slug', 'corniche')->firstOrFail();
        $moqbel = Location::query()->where('slug', 'moqbel')->firstOrFail();

        $project1 = app(CreateProjectAction::class)->execute(new CreateProjectData($newBs->id, 'كمبوند النيل جاردنز', 'شركة الواحة للتطوير', 'كمبوند سكني متكامل الخدمات ببني سويف الجديدة.', 2027), $manager);
        $project2 = app(CreateProjectAction::class)->execute(new CreateProjectData($zohour->id, 'أبراج الزهور بلازا', 'الزهور للاستثمار العقاري', 'أبراج سكنية وتجارية حديثة وسط الخدمات.', 2026), $manager);

        // 1. Sale Cash Apartment (Hay El Zohour)
        $prop1 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '165.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة 165 متر سوبر لوكس بقلب حي الزهور',
            descriptionAr: "شقة بحري بالكامل دور مميز قريبة من شارع عبد السلام عارف والخدمات.\nتشطيب ألترا سوبر لوكس، 3 غرف نوم + ريسبشن 3 قطع + 2 حمام.",
            roomsCount: 3,
            bathroomsCount: 2,
            floorNumber: 4,
            totalFloors: 10,
            ownerId: $owner1->id,
            projectId: $project2->id,
            assignedAgentId: $agent1->id,
        ), [200, 150, 90], [
            'prop-zohour-apt.jpg',
            'prop-interior-suite.jpg',
            'prop-investment-apt.jpg',
        ], ['29.0718500', '31.0914500']);
        $list1 = $this->publishListing($manager, $prop1, new SaveListingData(OfferType::Sale, '1850000.00', acceptsCash: true, isNegotiable: true));

        // 2. Sale Installment Villa (New Beni Suef)
        $prop2 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::Developer,
            locationId: $newBs->id,
            category: PropertyCategory::Villa,
            areaSqm: '340.00',
            finishingStatus: FinishingStatus::SemiFinished,
            titleAr: 'فيلا مستقلة بالتقسيط في كمبوند النيل جاردنز',
            descriptionAr: 'فيلا بحديقة خاصة 120م ومدخل مستقل على شارع رئيسي ببني سويف الجديدة مع أنظمة تقسيط تصل إلى 5 سنوات.',
            roomsCount: 5,
            bathroomsCount: 4,
            totalFloors: 2,
            ownerId: $owner2->id,
            projectId: $project1->id,
            assignedAgentId: $agent2->id,
        ), [36, 110, 95], [
            'prop-nile-gardens-villa.jpg',
            'prop-newbs-compound.jpg',
            'prop-interior-suite.jpg',
        ], ['29.0419000', '31.1589000']);
        $list2 = $this->publishListing($manager, $prop2, new SaveListingData(OfferType::Sale, '4600000.00', acceptsCash: true, cashPrice: '4150000.00', acceptsInstallments: true));
        app(SaveInstallmentPlanAction::class)->execute($list2, new SaveInstallmentPlanData('خطة 4 سنوات ربع سنوية', '4600000.00', '1150000.00', 16, '215625.00', InstallmentFrequency::Quarterly, 'شركة الواحة للتطوير', isPrimary: true, deliveryDate: '2027-06-01'), $manager);
        app(SaveInstallmentPlanAction::class)->execute($list2, new SaveInstallmentPlanData('خطة 5 سنوات شهرية', '4900000.00', '980000.00', 60, '65333.33', InstallmentFrequency::Monthly, 'شركة الواحة للتطوير', isPrimary: false, deliveryDate: '2027-06-01'), $manager);

        // 3. Sale Installment Apartment (New Beni Suef)
        $prop3 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::Developer,
            locationId: $newBs->id,
            category: PropertyCategory::Apartment,
            areaSqm: '140.00',
            finishingStatus: FinishingStatus::SemiFinished,
            titleAr: 'شقة 140م بمقدم 25% وتقسيط 36 شهر ببني سويف الجديدة',
            descriptionAr: 'تخطيط هندسي مثالي يطل على لاند سكيب مباشر، استلام فوري.',
            roomsCount: 3,
            bathroomsCount: 2,
            floorNumber: 2,
            totalFloors: 5,
            ownerId: $owner2->id,
            projectId: $project1->id,
            assignedAgentId: $agent1->id,
        ), [45, 95, 130], ['prop-newbs-compound.jpg', 'prop-interior-suite.jpg'], ['29.0454000', '31.1532000']);
        $list3 = $this->publishListing($manager, $prop3, new SaveListingData(OfferType::Sale, '1680000.00', acceptsCash: false, acceptsInstallments: true));
        app(SaveInstallmentPlanAction::class)->execute($list3, new SaveInstallmentPlanData('خطة 3 سنوات شهرية', '1680000.00', '420000.00', 36, '35000.00', InstallmentFrequency::Monthly, 'شركة الواحة للتطوير', isPrimary: true), $manager);

        // 4. Rent Furnished Apartment (Corniche)
        $prop4 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $corniche->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::Furnished,
            titleAr: 'شقة مفروشة بالكامل بإطلالة مباشرة على كورنيش النيل',
            descriptionAr: 'فرش فندقي حديث، مكيفة بالكامل، قريبة من جامعة بني سويف.',
            roomsCount: 3,
            bathroomsCount: 2,
            floorNumber: 6,
            totalFloors: 11,
            ownerId: $owner3->id,
            assignedAgentId: $agent1->id,
        ), [30, 120, 165], ['prop-corniche-furnished.jpg', 'prop-interior-suite.jpg'], ['29.0652000', '31.1039000']);
        $this->publishListing($manager, $prop4, new SaveListingData(OfferType::Rent, '11500.00', rentPeriod: RentPeriod::Monthly, isNegotiable: true));

        // 5. Rent Commercial Shop (Moqbel)
        $prop5 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::ExternalBroker,
            locationId: $moqbel->id,
            category: PropertyCategory::Shop,
            areaSqm: '75.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'محل تجاري 75م واجهة زجاجية بشارع حيوي بمقبل',
            descriptionAr: 'مناسب لصيدلية أو مقر شركة أو براند تجاري، عداد كهرباء تجاري 3 فاز.',
            floorNumber: 0,
            totalFloors: 6,
            externalBrokerId: $broker->id,
            assignedAgentId: $agent2->id,
        ), [115, 85, 65], ['prop-moqbel-shop.jpg'], ['29.0684500', '31.0978500']);
        $this->publishListing($manager, $prop5, new SaveListingData(OfferType::Rent, '18000.00', rentPeriod: RentPeriod::Monthly));

        // 6. Reserved Sale Duplex (shows "محجوز" badge and disabled viewing form)
        $prop6 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '230.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'دوبلكس فاخر 230م بحديقة ومدخل خاص بحي الزهور',
            descriptionAr: 'دوبلكس أرضي وأول بسلم داخلي رخام وتشطيب حديث.',
            roomsCount: 4,
            bathroomsCount: 3,
            floorNumber: 1,
            totalFloors: 8,
            ownerId: $owner1->id,
            assignedAgentId: $agent1->id,
        ), [145, 70, 85], ['prop-zohour-duplex.jpg', 'prop-interior-suite.jpg'], ['29.0734000', '31.0942000']);
        $this->publishListing($manager, $prop6, new SaveListingData(OfferType::Sale, '2950000.00', acceptsCash: true));

        // 7. Rented-for-sale Apartment with active tenancy disclosure
        $prop7 = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $corniche->id,
            category: PropertyCategory::Apartment,
            areaSqm: '155.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة استثمارية للبيع بعائد إيجاري قائم قرب الكورنيش',
            descriptionAr: 'فرصة استثمارية بعقد إيجار ساري وموثق وعائد شهري فوري للمشتري.',
            roomsCount: 3,
            bathroomsCount: 2,
            floorNumber: 3,
            totalFloors: 9,
            ownerId: $owner3->id,
            assignedAgentId: $agent2->id,
            ownerAuthorizesSaleWhileRented: true,
            leaseEndDate: '2027-08-31',
            currentMonthlyRent: '8500.00',
            tenantVacatesOnSale: false,
        ), [135, 105, 55], ['prop-investment-apt.jpg', 'prop-interior-suite.jpg'], ['29.0663500', '31.1059000']);
        $this->publishListing($manager, $prop7, new SaveListingData(
            OfferType::Sale,
            '2050000.00',
            acceptsCash: true,
            disclosesActiveTenancy: true,
            tenancyDisclosureSummary: 'العقار مؤجر حالياً لعائلة بعقد موثق ينتهي في أغسطس 2027 بقيمة 8,500 ج.م شهرياً.',
        ));
        app(VerifyPropertyAvailabilityAction::class)->execute(
            $prop7,
            new VerifyPropertyData(AvailabilityStatus::Rented, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
            $manager,
        );

        // 8. Pending Public Owner Submission (for /admin/owner-requests & /owner/track)
        $publicRequest = app(SubmitPublicOwnerPropertyAction::class)->execute(new SubmitPublicOwnerPropertyData(
            ownerName: 'أ. محمود فتحي',
            ownerPhone: '01055667788',
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '135.00',
            finishingStatus: FinishingStatus::SemiFinished,
            titleAr: 'شقة 135م نصف تشطيب مطلوبة للمراجعة',
            offerType: OfferType::Sale,
            askingPrice: '1320000.00',
            roomsCount: 3,
            bathroomsCount: 2,
            ownerConsentGranted: true,
            marketingConsentGranted: true,
        ));

        // Customers, Inquiries, Interactions, Viewings, Reservation, Completed Deal + Ledger
        $cust1 = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('م. طارق إبراهيم', '01066112233', CustomerSource::WalkIn, ContactChannel::WhatsApp, budgetMin: '1500000.00', budgetMax: '2500000.00', assignedAgentId: $agent1->id), $manager);
        $cust2 = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('د. رانيا مصطفى', '01177223344', CustomerSource::Referral, ContactChannel::Phone, budgetMin: '3000000.00', budgetMax: '5000000.00', assignedAgentId: $agent2->id), $manager);

        app(ReservePropertyAction::class)->execute(
            new ReservePropertyData($prop6->id, $cust1->id, CarbonImmutable::now()->addDays(3), 'عربون جدية حجز لمدة 72 ساعة لمراجعة العقود', '50000.00'),
            $manager,
        );

        $inquiry = app(CreateInquiryAction::class)->execute(new CreateInquiryData(
            customerName: 'م. طارق إبراهيم',
            customerPhone: '01066112233',
            inquiryType: InquiryType::ViewingRequest,
            propertyId: $prop1->id,
            listingId: $list1->id,
            preferredDate: now()->addDays(2)->toDateString(),
            message: 'أرغب في معاينة الشقة عصراً.',
        ));

        app(LogCustomerInteractionAction::class)->execute(
            new LogCustomerInteractionData($cust1->id, InteractionChannel::Call, 'تم تأكيد الميزانية والمنطقة المطلوبة وإرسال تفاصيل شقة حي الزهور.', CarbonImmutable::now()->addDay()),
            $agent1,
        );

        $viewing1 = app(ScheduleViewingAction::class)->execute(new ScheduleViewingData($prop1->id, $cust1->id, CarbonImmutable::now()->addDays(2), $list1->id, $inquiry->id, $agent1->id), $agent1);
        app(UpdateViewingStatusAction::class)->execute($viewing1, new UpdateViewingStatusData(ViewingStatus::Confirmed), $agent1);

        $viewing2 = app(ScheduleViewingAction::class)->execute(new ScheduleViewingData($prop2->id, $cust2->id, CarbonImmutable::now()->addDay(), $list2->id, agentId: $agent2->id), $agent2);
        app(UpdateViewingStatusAction::class)->execute($viewing2, new UpdateViewingStatusData(ViewingStatus::Confirmed), $agent2);
        app(UpdateViewingStatusAction::class)->execute($viewing2->refresh(), new UpdateViewingStatusData(ViewingStatus::Completed, customerFeedback: 'أبدى العميل إعجابه بتخطيط الفيلا.'), $agent2);

        // Completed Sale Deal for Ledger Showcase (creates 8th property, sells it cleanly, generates CommissionReceivable + AgentCommissionPayable)
        $soldProp = $this->createApprovedProperty($manager, new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '145.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة مباعة بحي الزهور (صفقة مكتملة)',
            ownerId: $owner1->id,
            assignedAgentId: $agent1->id,
        ), [90, 90, 90]);
        $soldList = $this->publishListing($manager, $soldProp, new SaveListingData(OfferType::Sale, '1600000.00'));

        $deal = app(CreateDealAction::class)->execute(new CreateDealData($soldProp->id, $soldList->id, $cust1->id, $agent1->id, PaymentMode::Cash, agreedPrice: '1600000.00'), $manager);
        $deal = app(TransitionDealStatusAction::class)->execute($deal, new TransitionDealStatusData(DealStatus::Negotiating, $deal->version), $manager);
        $deal = app(TransitionDealStatusAction::class)->execute($deal, new TransitionDealStatusData(DealStatus::Agreed, $deal->version, '1600000.00'), $manager);
        app(CompleteDealAction::class)->execute($deal, new CompleteDealData($deal->version, notes: 'تم التوقيع النهائي واستلام الدفعة.'), $manager);

        /** @var ?LedgerEntry $receivable */
        $receivable = LedgerEntry::query()->where('deal_id', $deal->id)->where('entry_type', LedgerEntryType::CommissionReceivable->value)->first();
        if ($receivable !== null) {
            app(RecordPaymentAction::class)->execute($receivable, new RecordPaymentData('20000.00', PaymentMethod::InstaPay, 'INSTA-2026-001'), $finance);
        }

        app(CreateLedgerEntryAction::class)->execute(new CreateLedgerEntryData(
            entryType: LedgerEntryType::MarketingExpense,
            direction: LedgerDirection::Outflow,
            description: 'حملة إعلانات ممولة لوحدات بني سويف الجديدة',
            totalAmount: '3500.00',
            propertyId: $prop2->id,
        ), $finance);

        $this->command?->info("Demo seeded! Public tracking code: {$publicRequest->tracking_code} | Showcase property: {$prop1->code}");
    }

    private function findOrCreateStaff(string $name, string $email, UserRole $role, string $phone, User $actor): User
    {
        /** @var ?User $existing */
        $existing = User::query()->where('email', $email)->first();
        if ($existing !== null) {
            return $existing;
        }

        return app(CreateUserAction::class)->execute(
            new CreateUserData($name, $email, 'Password@123', $role, $phone),
            $actor,
        );
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     * @param  list<string>  $editorialFiles
     * @param  ?array{0: string, 1: string}  $coords
     */
    private function createApprovedProperty(User $manager, CreatePropertyData $data, array $rgb, array $editorialFiles = [], ?array $coords = null): Property
    {
        $property = app(CreatePropertyAction::class)->execute($data, $manager);
        if ($coords !== null) {
            $property->update([
                'latitude' => $coords[0],
                'longitude' => $coords[1],
            ]);
            $property = $property->refresh();
        }
        $property = app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

        $attached = false;
        foreach ($editorialFiles as $idx => $fileName) {
            $sourcePath = public_path('images/editorial/'.$fileName);
            if (is_file($sourcePath)) {
                $tmpPath = storage_path("app/private/demo_{$property->code}_{$idx}.jpg");
                @copy($sourcePath, $tmpPath);
                app(AttachPropertyMediaAction::class)->execute($property, $tmpPath, AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS, $manager);
                @unlink($tmpPath);
                $attached = true;
            }
        }

        if (! $attached) {
            $tmpPath = storage_path("app/private/demo_{$property->code}.png");
            $this->generateDemoImage($tmpPath, $rgb);
            app(AttachPropertyMediaAction::class)->execute($property, $tmpPath, AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS, $manager);
            @unlink($tmpPath);
        }

        return $property->refresh();
    }

    private function publishListing(User $manager, Property $property, SaveListingData $data): Listing
    {
        $listing = app(SaveListingAction::class)->execute($property, $data, $manager);

        return app(TransitionListingStatusAction::class)->execute(
            $listing,
            new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
            $manager,
        );
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private function generateDemoImage(string $path, array $rgb): void
    {
        $img = imagecreatetruecolor(1200, 900);
        $bg = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
        $accent = imagecolorallocate($img, min(255, $rgb[0] + 45), min(255, $rgb[1] + 45), min(255, $rgb[2] + 45));
        $light = imagecolorallocate($img, 248, 245, 240);
        imagefilledrectangle($img, 0, 0, 1200, 900, (int) $bg);
        imagefilledrectangle($img, 80, 120, 1120, 780, (int) $accent);
        imagefilledrectangle($img, 140, 220, 480, 680, (int) $light);
        imagefilledrectangle($img, 540, 220, 1060, 430, (int) $light);
        imagefilledrectangle($img, 540, 470, 1060, 680, (int) $light);
        imagepng($img, $path);
        imagedestroy($img);
    }
}
