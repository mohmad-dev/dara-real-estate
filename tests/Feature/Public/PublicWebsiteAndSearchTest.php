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
use App\Domains\Users\Enums\UserRole;
use App\Livewire\Public\CatalogPage;
use App\Livewire\Public\ContactCallbackPage;
use App\Livewire\Public\FavoritesComparePage;
use App\Livewire\Public\ListingShowPage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function makePublicTestManager(): User
{
    $user = User::factory()->create();
    $user->assignRole(UserRole::Manager->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('serves all public SSR Arabic RTL pages and filters sale, rent, installment, and Arabic search accurately', function (): void {
    $manager = makePublicTestManager();
    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    $newBs = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    // Cash-only sale apartment
    $cashProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ألترا سوبر لوكس بحي الزهور',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($cashProp, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $cashListing = app(SaveListingAction::class)->execute($cashProp, new SaveListingData(OfferType::Sale, '1650000.00'), $manager);
    app(TransitionListingStatusAction::class)->execute($cashListing, new TransitionListingStatusData(PublicationStatus::Published, $cashListing->version), $manager);

    // Installment sale villa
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

    $this->get(route('public.home'))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('FAQPage')
        ->assertSee('data-tagline-section', false)
        ->assertSee('#main-content', false)
        ->assertSee(__('public.districts.title'))
        ->assertSee(__('public.calculator.title'))
        ->assertSee($cashProp->code)
        ->assertSee($instProp->code)
        ->assertSee($rentProp->code);

    $this->get(route('public.privacy'))
        ->assertOk()
        ->assertSee(__('public.legal.privacy_title'));

    $this->get(route('public.terms'))
        ->assertOk()
        ->assertSee(__('public.legal.terms_title'));

    $this->get('/non-existent-page-404-check')
        ->assertNotFound()
        ->assertSee(__('public.errors.not_found_title'));

    $this->get(route('public.sale'))
        ->assertOk()
        ->assertSee($cashProp->code)
        ->assertSee($instProp->code)
        ->assertDontSee($rentProp->code);

    $this->get(route('public.rent'))
        ->assertOk()
        ->assertSee($rentProp->code)
        ->assertSee($rentProp->title_ar)
        ->assertDontSee($cashProp->code)
        ->assertDontSee($cashProp->title_ar);

    $this->get(route('public.installment'))
        ->assertOk()
        ->assertSee($instProp->code)
        ->assertSee($instProp->title_ar)
        ->assertDontSee($cashProp->code)
        ->assertDontSee($rentProp->code);

    $this->get(route('public.favorites'))->assertOk();
    $this->get(route('public.contact'))->assertOk();

    // Normalized Arabic search (الترا without hamza, ١٥٠ Arabic-Indic digits via code/area, ه instead of ة)
    Livewire::test(CatalogPage::class, ['section' => 'sale'])
        ->set('q', 'شقه الترا بحي الزهور')
        ->assertSee($cashProp->code)
        ->assertDontSee($instProp->code);
});

it('renders canonical listing details with JSON-LD, hides private data, guards reserved viewings, and enforces tenancy disclosure', function (): void {
    Storage::fake('public');
    Storage::fake('private');

    $manager = makePublicTestManager();
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'سري للغاية المالك', phone: '01099112233'),
        $manager,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '170.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة بإطلالة رئيسية ١٧٠م',
            ownerId: $owner->id,
            internalNotes: 'عمولة خاصة ومفتاح لدى البواب - سري',
            ownerAuthorizesSaleWhileRented: true,
            leaseEndDate: '2027-06-30',
            currentMonthlyRent: '9500.00',
            tenantVacatesOnSale: false,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    // Attach 1 public photo and 1 private agreement -> ONLY public photo must be exposed
    app(AttachPropertyMediaAction::class)->execute($property, UploadedFile::fake()->image('room.jpg', 900, 600), AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS, $manager);
    app(AttachPropertyMediaAction::class)->execute($property, UploadedFile::fake()->image('secret-deed.jpg', 600, 800), AttachPropertyMediaAction::COLLECTION_AGREEMENTS, $manager);

    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(
            offerType: OfferType::Sale,
            askingPrice: '2100000.00',
            disclosesActiveTenancy: true,
            tenancyDisclosureSummary: 'العقار مؤجر حالياً بعقد موثق حتى منتصف 2027.',
        ),
        $manager,
    );
    $listing = app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    // Move property to Rented while sale listing has disclosure -> stays publicly visible with disclosure!
    app(VerifyPropertyAvailabilityAction::class)->execute(
        $property,
        new VerifyPropertyData(AvailabilityStatus::Rented, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
        $manager,
    );

    $canonicalUrl = route('public.listing.show', [
        'offerType' => 'sale',
        'code' => $property->code,
        'slug' => $property->slug,
    ]);

    // Wrong slug redirects cleanly to canonical URL
    $this->get('/sale/'.$property->code.'/wrong-slug')
        ->assertRedirect($canonicalUrl);

    $this->get($canonicalUrl)
        ->assertOk()
        ->assertSee('RealEstateListing')
        ->assertSee('العقار مؤجر حالياً بعقد موثق حتى منتصف 2027.')
        ->assertSee($property->code)
        ->assertDontSee('سري للغاية المالك')
        ->assertDontSee('01099112233')
        ->assertDontSee('مفتاح لدى البواب')
        ->assertDontSee('secret-deed.jpg');

    // Public viewing form submission records inquiry + separate consents
    Livewire::test(ListingShowPage::class, [
        'offerType' => 'sale',
        'code' => $property->code,
        'slug' => $property->slug,
    ])
        ->set('customerName', 'حسام عبد الكريم')
        ->set('customerPhone', '01144556677')
        ->set('contactConsentGranted', true)
        ->set('marketingConsentGranted', false)
        ->call('submitViewing')
        ->assertHasNoErrors()
        ->assertSet('viewingSubmitted', true);

    /** @var Inquiry $inquiry */
    $inquiry = Inquiry::query()->where('property_id', $property->id)->firstOrFail();
    expect($inquiry->inquiry_type)->toBe(InquiryType::ViewingRequest);
    $consents = ConsentRecord::query()->where('customer_id', $inquiry->customer_id)->pluck('granted', 'purpose')->all();
    expect($consents)->toBe([
        ConsentPurpose::ContactRequest->value => true,
        ConsentPurpose::Marketing->value => false,
    ]);

    // Reserve property -> shows Reserved badge and disables viewing form & rejects direct Livewire attempt
    $property->refresh();
    app(VerifyPropertyAvailabilityAction::class)->execute(
        $property,
        new VerifyPropertyData(AvailabilityStatus::Available, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
        $manager,
    );
    app(ReservePropertyAction::class)->execute(
        new ReservePropertyData($property->id, $inquiry->customer_id, CarbonImmutable::now()->addDay(), 'عربون حجز'),
        $manager,
    );

    $this->get($canonicalUrl)
        ->assertOk()
        ->assertSee(__('public.card.reserved_badge'))
        ->assertSee(__('public.detail.reserved_notice_title'));

    Livewire::test(ListingShowPage::class, [
        'offerType' => 'sale',
        'code' => $property->code,
        'slug' => $property->slug,
    ])
        ->set('customerName', 'عميل متأخر')
        ->set('customerPhone', '01244556677')
        ->set('contactConsentGranted', true)
        ->call('submitViewing')
        ->assertHasErrors(['customerName']);

    // Favorites/compare hides non-publicly-visible IDs safely
    $hiddenProp = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '100.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'عقار غير منشور',
        ),
        $manager,
    );
    $draftListing = app(SaveListingAction::class)->execute($hiddenProp, new SaveListingData(OfferType::Sale, '900000.00'), $manager);

    Livewire::test(FavoritesComparePage::class)
        ->call('syncSaved', [$listing->id, $draftListing->id], [$listing->id, $draftListing->id])
        ->assertSee($property->code)
        ->assertDontSee($hiddenProp->code);

    // Public callback form creates CallbackRequest inquiry + separate consents
    Livewire::test(ContactCallbackPage::class)
        ->set('customerName', 'داليا حسن')
        ->set('customerPhone', '01533445566')
        ->set('message', 'أبحث عن شقة 140 متر ببني سويف.')
        ->set('contactConsentGranted', true)
        ->set('marketingConsentGranted', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('submitted', true);

    expect(Inquiry::query()->where('inquiry_type', InquiryType::CallbackRequest->value)->exists())->toBeTrue();
});
