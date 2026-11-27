<?php

use App\Domains\Customers\Enums\ConsentPurpose;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\ConsentRecord;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Deals\Actions\ReservePropertyAction;
use App\Domains\Deals\Data\ReservePropertyData;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveInstallmentPlanAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveInstallmentPlanData;
use App\Domains\Properties\Data\SaveListingData;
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
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

function makePublicApiManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(UserRole::Manager->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
    RateLimiter::clear('public_form:api_viewing_request:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:api_contact_callback:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:api_owner_submit:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:api_owner_change_request:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:api_owner_track:'.sha1('127.0.0.1'));
});

it('serves bootstrap metadata, filtered catalog listings, Arabic search, favorites sync, and detail without leaking private media or notes', function (): void {
    Storage::fake('public');
    Storage::fake('private');

    $manager = makePublicApiManager();
    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    $newBs = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'المالك السري', phone: '01099887766'),
        $manager,
    );

    // Cash apartment with public photo + private deed + active-tenancy disclosure
    $cashProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ألترا سوبر لوكس بحي الزهور',
            ownerId: $owner->id,
            internalNotes: 'ملاحظات سرية داخلية لا تظهر في الـ API',
            ownerAuthorizesSaleWhileRented: true,
            leaseEndDate: '2027-06-30',
            currentMonthlyRent: '9000.00',
            tenantVacatesOnSale: true,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($cashProp, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    app(AttachPropertyMediaAction::class)->execute($cashProp, UploadedFile::fake()->image('room.jpg', 900, 600), AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS, $manager);
    app(AttachPropertyMediaAction::class)->execute($cashProp, UploadedFile::fake()->image('secret-deed.jpg', 600, 800), AttachPropertyMediaAction::COLLECTION_AGREEMENTS, $manager);

    $cashListing = app(SaveListingAction::class)->execute(
        $cashProp,
        new SaveListingData(
            offerType: OfferType::Sale,
            askingPrice: '1500000.00',
            disclosesActiveTenancy: true,
            tenancyDisclosureSummary: 'مؤجرة حتى منتصف 2027 مع التزام المستأجر بالإخلاء عند البيع.',
        ),
        $manager,
    );
    app(TransitionListingStatusAction::class)->execute($cashListing, new TransitionListingStatusData(PublicationStatus::Published, $cashListing->version), $manager);

    // Installment villa
    $instProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::Developer,
            locationId: $newBs->id,
            category: PropertyCategory::Villa,
            areaSqm: '320.00',
            finishingStatus: FinishingStatus::SemiFinished,
            titleAr: 'فيلا مستقلة بالتقسيط ببني سويف الجديدة',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($instProp, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $instListing = app(SaveListingAction::class)->execute(
        $instProp,
        new SaveListingData(OfferType::Sale, '4200000.00', acceptsCash: false, acceptsInstallments: true),
        $manager,
    );
    app(SaveInstallmentPlanAction::class)->execute(
        $instListing,
        new SaveInstallmentPlanData(
            planNameAr: 'خطة 4 سنوات',
            totalPrice: '4200000.00',
            downPayment: '1200000.00',
            installmentsCount: 48,
            installmentAmount: '62500.00',
            frequency: InstallmentFrequency::Monthly,
            developerOrSeller: 'شركة التطوير العقاري',
            isPrimary: true,
        ),
        $manager,
    );
    app(TransitionListingStatusAction::class)->execute($instListing, new TransitionListingStatusData(PublicationStatus::Published, $instListing->version), $manager);

    // Rent shop
    $rentProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Shop,
            areaSqm: '60.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'محل تجاري للإيجار الشهري',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($rentProp, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $rentListing = app(SaveListingAction::class)->execute(
        $rentProp,
        new SaveListingData(OfferType::Rent, '12000.00', rentPeriod: RentPeriod::Monthly),
        $manager,
    );
    app(TransitionListingStatusAction::class)->execute($rentListing, new TransitionListingStatusData(PublicationStatus::Published, $rentListing->version), $manager);

    // Draft property (must NEVER be publicly visible)
    $draftProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '110.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة غير منشورة مسودة',
        ),
        $manager,
    );
    app(SaveListingAction::class)->execute($draftProp, new SaveListingData(OfferType::Sale, '950000.00'), $manager);

    // 1. Bootstrap metadata & live stats
    $bootstrap = $this->getJson('/api/v1/bootstrap')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertJsonPath('data.stats.published_listings_count', 3)
        ->assertJsonPath('data.stats.installment_listings_count', 1)
        ->assertJsonPath('data.config.currency', 'EGP')
        ->assertJsonStructure([
            'data' => [
                'stats' => ['published_listings_count', 'installment_listings_count', 'installment_plans_count', 'districts_count'],
                'config' => ['whatsapp_number', 'currency', 'privacy_notice_version'],
                'locations',
                'spotlight_districts',
                'options' => ['categories', 'finishing_statuses', 'offer_types', 'rent_periods', 'owner_types', 'contact_channels', 'owner_request_types'],
            ],
        ]);
    expect($bootstrap->json('data.options.categories.apartment'))->toBeString();

    // 2. Catalog sections & Arabic normalized search & codes sync
    $this->getJson('/api/v1/listings?section=sale&sort=price_desc')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.property.code', $instProp->code)
        ->assertJsonPath('data.1.property.code', $cashProp->code);

    $this->getJson('/api/v1/listings?section=rent')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.property.code', $rentProp->code);

    $this->getJson('/api/v1/listings?section=installment')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.property.code', $instProp->code)
        ->assertJsonPath('data.0.primary_installment_plan.plan_name_ar', 'خطة 4 سنوات');

    $this->getJson('/api/v1/listings?section=sale&q='.urlencode('شقه الترا بحي الزهور'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.property.code', $cashProp->code);

    $this->getJson("/api/v1/listings?codes={$cashProp->code},{$rentProp->code},{$draftProp->code}")
        ->assertOk()
        ->assertJsonCount(2, 'data');

    // 3. Listing details + privacy boundary + draft 404 + rented disclosure
    app(VerifyPropertyAvailabilityAction::class)->execute(
        $cashProp,
        new VerifyPropertyData(AvailabilityStatus::Rented, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
        $manager,
    );

    $detail = $this->getJson("/api/v1/listings/{$cashProp->code}")
        ->assertOk()
        ->assertJsonPath('data.property.code', $cashProp->code)
        ->assertJsonPath('data.price_per_sqm', '10000.00')
        ->assertJsonPath('data.tenancy_disclosure_summary', 'مؤجرة حتى منتصف 2027 مع التزام المستأجر بالإخلاء عند البيع.')
        ->assertJsonPath('data.property.can_request_viewing', true)
        ->assertJsonCount(1, 'data.gallery')
        ->assertJsonCount(1, 'similar_listings');

    $detailJson = (string) $detail->getContent();
    expect($detailJson)
        ->not->toContain('secret-deed.jpg')
        ->not->toContain('ملاحظات سرية داخلية')
        ->not->toContain('المالك السري')
        ->not->toContain('01099887766');

    $this->getJson("/api/v1/listings/{$draftProp->code}")->assertNotFound();
});

it('creates viewing and callback inquiries with consents, blocks reserved viewings, and enforces rate limits', function (): void {
    $manager = makePublicApiManager();
    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $prop = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '140.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة مميزة للمعاينة',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($prop, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listing = app(SaveListingAction::class)->execute($prop, new SaveListingData(OfferType::Sale, '1800000.00'), $manager);
    app(TransitionListingStatusAction::class)->execute($listing, new TransitionListingStatusData(PublicationStatus::Published, $listing->version), $manager);

    $this->postJson("/api/v1/listings/{$prop->code}/viewings", [
        'customer_name' => 'أحمد محمود',
        'customer_phone' => '01144556677',
        'preferred_date' => '2026-12-10',
        'preferred_contact_channel' => 'whatsapp',
        'message' => 'يفضل الفترة الصباحية.',
        'contact_consent_granted' => true,
        'marketing_consent_granted' => false,
    ])
        ->assertCreated()
        ->assertJsonStructure(['message', 'data' => ['inquiry_id', 'status']]);

    /** @var Inquiry $inquiry */
    $inquiry = Inquiry::query()->where('property_id', $prop->id)->firstOrFail();
    expect($inquiry->inquiry_type)->toBe(InquiryType::ViewingRequest);
    $consents = ConsentRecord::query()->where('customer_id', $inquiry->customer_id)->pluck('granted', 'purpose')->all();
    expect($consents)->toBe([
        ConsentPurpose::ContactRequest->value => true,
        ConsentPurpose::Marketing->value => false,
    ]);

    // Reserve property -> blocks further public viewing requests (422)
    app(ReservePropertyAction::class)->execute(
        new ReservePropertyData($prop->id, $inquiry->customer_id, CarbonImmutable::now()->addDay(), 'عربون حجز'),
        $manager,
    );

    $this->getJson("/api/v1/listings/{$prop->code}")
        ->assertOk()
        ->assertJsonPath('data.property.is_reserved', true)
        ->assertJsonPath('data.property.can_request_viewing', false);

    $this->postJson("/api/v1/listings/{$prop->code}/viewings", [
        'customer_name' => 'عميل آخر',
        'customer_phone' => '01244556677',
        'contact_consent_granted' => true,
    ])->assertStatus(422);

    // Public callback inquiry & rate limit (429)
    $this->postJson('/api/v1/inquiries', [
        'customer_name' => 'منى عادل',
        'customer_phone' => '01533445566',
        'preferred_contact_channel' => 'phone',
        'message' => 'أحتاج استشارة لشراء شقة.',
        'contact_consent_granted' => true,
        'marketing_consent_granted' => true,
    ])->assertCreated();

    expect(Inquiry::query()->where('inquiry_type', InquiryType::CallbackRequest->value)->exists())->toBeTrue();

    $limit = (int) config('brokerage.public_form_rate_limit_per_minute', 5);
    for ($i = 1; $i < $limit; $i++) {
        $this->postJson('/api/v1/inquiries', [
            'customer_name' => 'عميل متكرر '.$i,
            'customer_phone' => '0100000000'.$i,
            'contact_consent_granted' => true,
        ])->assertCreated();
    }

    $this->postJson('/api/v1/inquiries', [
        'customer_name' => 'محاولة زائدة',
        'customer_phone' => '01099999999',
        'contact_consent_granted' => true,
    ])->assertStatus(429);
});

it('supports public owner property submission with private photos, change request matching, and tracking lookup', function (): void {
    Storage::fake('private');

    $manager = makePublicApiManager();
    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $submission = $this->post('/api/v1/owner-submissions', [
        'owner_name' => 'سامي نبيل',
        'owner_phone' => '01022334455',
        'owner_type' => 'individual',
        'location_id' => $zohour->id,
        'category' => 'apartment',
        'finishing_status' => 'super_lux',
        'area_sqm' => '180',
        'title_ar' => 'شقة المالك 180م بالزهور',
        'offer_type' => 'sale',
        'asking_price' => '2400000',
        'owner_consent_granted' => '1',
        'marketing_consent_granted' => '0',
        'photos' => [
            UploadedFile::fake()->image('owner-room.jpg', 800, 600),
        ],
    ], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonStructure(['message', 'data' => ['tracking_code', 'property_code', 'status']]);

    $trackingCode = (string) $submission->json('data.tracking_code');
    $propertyCode = (string) $submission->json('data.property_code');

    /** @var Property $submittedProperty */
    $submittedProperty = Property::query()->where('code', $propertyCode)->firstOrFail();
    expect($submittedProperty->getMedia('pending_owner_photos'))->toHaveCount(1);

    // Track owner submission without exposing owner phone
    $track = $this->getJson("/api/v1/owner-requests/{$trackingCode}")
        ->assertOk()
        ->assertJsonPath('data.tracking_code', $trackingCode)
        ->assertJsonPath('data.property_code', $propertyCode);
    expect((string) $track->getContent())->not->toContain('01022334455');

    // Change request with wrong owner phone -> 422
    $this->postJson('/api/v1/owner-requests', [
        'owner_phone' => '01299887766',
        'property_code' => $propertyCode,
        'request_type' => 'price_change',
        'new_asking_price' => '2300000',
    ])->assertStatus(422);

    // Change request with matching owner phone -> 201
    $changeResp = $this->postJson('/api/v1/owner-requests', [
        'owner_phone' => '01022334455',
        'property_code' => $propertyCode,
        'request_type' => 'price_change',
        'offer_type' => 'sale',
        'new_asking_price' => '2300000',
        'notes' => 'تخفيض السعر لسرعة البيع',
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending');

    $changeTracking = (string) $changeResp->json('data.tracking_code');
    $this->getJson("/api/v1/owner-requests/{$changeTracking}")
        ->assertOk()
        ->assertJsonPath('data.request_type', 'price_change');

    $this->getJson('/api/v1/owner-requests/REQ-0000-NOTFOUND')->assertNotFound();
});

it('normalizes Arabic-Indic digits and single uploaded photo on public owner submission', function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
    $location = Location::query()->where('is_active', true)->firstOrFail();

    $submission = $this->post('/api/v1/owner-submissions', [
        'owner_name' => 'سارة أحمد',
        'owner_phone' => '٠١٠٠٩٩٨٨٧٧٦',
        'owner_type' => 'individual',
        'location_id' => $location->id,
        'category' => 'apartment',
        'finishing_status' => 'super_lux',
        'area_sqm' => '١٥٠',
        'title_ar' => 'شقة بأرقام عربية 150م',
        'offer_type' => 'sale',
        'asking_price' => '١٨٥٠٠٠٠',
        'owner_consent_granted' => '1',
        'marketing_consent_granted' => '0',
        'photos' => UploadedFile::fake()->image('single-photo.jpg', 800, 600),
    ], ['Accept' => 'application/json'])
        ->assertCreated();

    $propertyCode = (string) $submission->json('data.property_code');
    /** @var Property $prop */
    $prop = Property::query()->where('code', $propertyCode)->firstOrFail();
    expect($prop->getMedia('pending_owner_photos'))->toHaveCount(1);
});
