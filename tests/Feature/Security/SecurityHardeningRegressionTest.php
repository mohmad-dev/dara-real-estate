<?php

use App\Domains\Customers\Actions\ExportCustomersAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\ExportCustomersData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Models\Customer;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Location;
use App\Domains\Reports\Actions\ExportReportAction;
use App\Domains\Reports\Data\ExportReportData;
use App\Domains\Users\Enums\UserRole;
use App\Livewire\Owners\SubmitPropertyPage;
use App\Livewire\Public\ContactCallbackPage;
use App\Livewire\Public\ListingShowPage;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
    RateLimiter::clear('public_form:contact_callback:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:viewing_request:'.sha1('127.0.0.1'));
    RateLimiter::clear('public_form:owner_submit:'.sha1('127.0.0.1'));
});

it('sets strict security headers and Livewire-compatible CSP on public and admin responses', function (): void {
    foreach (['/', '/sale', '/admin/login'] as $uri) {
        $response = $this->get($uri);

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('X-XSS-Protection', '0');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        expect($csp)
            ->toContain("default-src 'self'")
            ->toContain("object-src 'none'")
            ->toContain("frame-ancestors 'self'");
    }
});

it('prevents IDOR on private media, scoped CRM records, and unauthorized exports without leaking phones', function (): void {
    Storage::fake('private');
    Storage::fake('public');

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $agentA = User::factory()->create();
    $agentA->assignRole(UserRole::Agent->value);

    $agentB = User::factory()->create();
    $agentB->assignRole(UserRole::Agent->value);

    $location = Location::query()->firstOrFail();

    $ownerPhone = '01099887766';
    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'مالك خاص', phone: $ownerPhone),
        $manager,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '160.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة مؤمنة',
            ownerId: $owner->id,
            assignedAgentId: $agentA->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $agreementMedia = app(AttachPropertyMediaAction::class)->execute(
        $property,
        UploadedFile::fake()->image('private-contract.jpg', 600, 800),
        AttachPropertyMediaAction::COLLECTION_AGREEMENTS,
        $manager,
    );

    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(OfferType::Sale, '1900000.00'),
        $manager,
    );
    app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    // Unauthenticated and Agent B cannot download Agent A's private agreement media
    $privateUrl = route('properties.private-media.download', ['property' => $property->id, 'media' => $agreementMedia->id]);
    $this->get($privateUrl)->assertRedirect();
    $this->actingAs($agentB)->get($privateUrl)->assertForbidden();

    // Agent A cannot see Agent B's customer (IDOR)
    $customerPhone = '01122334455';
    $customerB = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(
            name: 'عميل الوكيل ب',
            phone: $customerPhone,
            source: CustomerSource::WalkIn,
            assignedAgentId: $agentB->id,
        ),
        $manager,
    );

    expect(Customer::query()->visibleTo($agentA)->whereKey($customerB->id)->exists())->toBeFalse()
        ->and($agentA->can('view', $customerB))->toBeFalse();

    // Unauthorized exports throw AuthorizationException
    expect(fn () => app(ExportCustomersAction::class)->execute(new ExportCustomersData('Test'), $agentA))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(ExportReportAction::class)->execute(new ExportReportData('agent_performance', 'Test'), $agentA))
        ->toThrow(AuthorizationException::class);

    // Public response and activity logs never expose raw phone numbers
    $publicHtml = $this->get(route('public.listing.show', [
        'offerType' => 'sale',
        'code' => $property->code,
        'slug' => $property->slug,
    ]))->assertOk()->getContent();

    expect((string) $publicHtml)
        ->not->toContain($ownerPhone)
        ->not->toContain('1099887766');

    $allLogs = Activity::query()->get()->toJson(JSON_UNESCAPED_UNICODE);
    expect((string) $allLogs)
        ->not->toContain($ownerPhone)
        ->not->toContain($customerPhone);
});

it('rate-limits public inquiry, viewing, and owner submission forms', function (): void {
    config()->set('brokerage.public_form_rate_limit_per_minute', 2);

    $location = Location::query()->firstOrFail();

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '120.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة اختبار حد المعدل',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listing = app(SaveListingAction::class)->execute($property, new SaveListingData(OfferType::Sale, '1200000.00'), $manager);
    app(TransitionListingStatusAction::class)->execute($listing, new TransitionListingStatusData(PublicationStatus::Published, $listing->version), $manager);

    // ContactCallbackPage allows 2, blocks 3rd
    for ($i = 1; $i <= 2; $i++) {
        Livewire::test(ContactCallbackPage::class)
            ->set('customerName', 'عميل '.$i)
            ->set('customerPhone', '0101111222'.$i)
            ->set('contactConsentGranted', true)
            ->call('submit')
            ->assertHasNoErrors();
    }

    Livewire::test(ContactCallbackPage::class)
        ->set('customerName', 'عميل ثالث')
        ->set('customerPhone', '01011112229')
        ->set('contactConsentGranted', true)
        ->call('submit')
        ->assertHasErrors(['customerPhone']);

    // ListingShowPage viewing form allows 2, blocks 3rd
    for ($i = 1; $i <= 2; $i++) {
        Livewire::test(ListingShowPage::class, [
            'offerType' => 'sale',
            'code' => $property->code,
            'slug' => $property->slug,
        ])
            ->set('customerName', 'معاين '.$i)
            ->set('customerPhone', '0122222333'.$i)
            ->set('contactConsentGranted', true)
            ->call('submitViewing')
            ->assertHasNoErrors();
    }

    Livewire::test(ListingShowPage::class, [
        'offerType' => 'sale',
        'code' => $property->code,
        'slug' => $property->slug,
    ])
        ->set('customerName', 'معاين ثالث')
        ->set('customerPhone', '01222223339')
        ->set('contactConsentGranted', true)
        ->call('submitViewing')
        ->assertHasErrors(['customerPhone']);

    // SubmitPropertyPage allows 2, blocks 3rd
    for ($i = 1; $i <= 2; $i++) {
        Livewire::test(SubmitPropertyPage::class)
            ->set('ownerName', 'مالك '.$i)
            ->set('ownerPhone', '0153333444'.$i)
            ->set('locationId', (string) $location->id)
            ->set('areaSqm', '140')
            ->set('titleAr', 'شقة طرح رقم '.$i)
            ->set('askingPrice', '1400000')
            ->set('ownerConsentGranted', true)
            ->call('submit')
            ->assertHasNoErrors();
    }

    Livewire::test(SubmitPropertyPage::class)
        ->set('ownerName', 'مالك ثالث')
        ->set('ownerPhone', '01533334449')
        ->set('locationId', (string) $location->id)
        ->set('areaSqm', '140')
        ->set('titleAr', 'شقة طرح رقم 3')
        ->set('askingPrice', '1400000')
        ->set('ownerConsentGranted', true)
        ->call('submit')
        ->assertHasErrors(['ownerPhone']);
});

it('strips EXIF metadata into WebP public conversions and configures pgsql + private backup targets', function (): void {
    Storage::fake('public');
    Storage::fake('private');

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '145.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة اختبار إزالة EXIF',
        ),
        $manager,
    );

    $media = app(AttachPropertyMediaAction::class)->execute(
        $property,
        UploadedFile::fake()->image('camera-gps.jpg', 800, 600),
        AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS,
        $manager,
    );

    $cardPath = $media->getPath('card');
    expect(file_exists($cardPath))->toBeTrue();
    $bytes = (string) file_get_contents($cardPath);
    expect(substr($bytes, 0, 4))->toBe('RIFF')
        ->and(substr($bytes, 8, 4))->toBe('WEBP')
        ->and($bytes)->not->toContain('Exif');

    expect(config('backup.backup.source.databases'))->toBe(['pgsql'])
        ->and(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('backup.backup.source.files.include'))->toContain(storage_path('app/private'));
});
