<?php

use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;

it('serves seeded coordinates on /api/v1/map/properties and renders 3D map view', function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    expect($location->latitude)->not->toBeNull()
        ->and($location->longitude)->not->toBeNull();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '165.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة خريطة 3D بحي الزهور',
        ),
        $manager,
    );

    $approved = app(ReviewPropertyAction::class)->execute(
        $property,
        new ReviewPropertyData(ReviewStatus::Approved),
        $manager,
    );
    $listing = app(SaveListingAction::class)->execute(
        $approved,
        new SaveListingData(OfferType::Sale, '2250000.00'),
        $manager,
    );
    app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    $mapApi = $this->getJson('/api/v1/map/properties')
        ->assertOk()
        ->assertJsonPath('data.properties.0.code', $property->code)
        ->assertJsonPath('data.properties.0.location_slug', 'hay-el-zohour');

    expect($mapApi->json('data.properties.0.latitude'))->toBeFloat()
        ->and($mapApi->json('data.districts'))->not->toBeEmpty();

    $this->get('/map')
        ->assertOk()
        ->assertSee('dara-map')
        ->assertSee('maplibre-gl');
});

it('sets 24-hour availability verification intervals and handles /download/app safely', function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->where('slug', 'corniche')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '140.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة تحقق 24 ساعة',
        ),
        $manager,
    );

    $verified = app(VerifyPropertyAvailabilityAction::class)->execute(
        $property,
        new VerifyPropertyData(AvailabilityStatus::Available, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
        $manager,
    );

    expect($verified->verification_due_at)->not->toBeNull()
        ->and($verified->verification_due_at->diffInHours($verified->last_verified_at))->toBeLessThanOrEqual(24);

    // Download endpoint either streams the APK (200) or redirects cleanly when absent (302)
    $resp = $this->get('/download/app');
    expect(in_array($resp->getStatusCode(), [200, 302], true))->toBeTrue();
});
