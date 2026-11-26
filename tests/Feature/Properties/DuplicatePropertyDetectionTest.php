<?php

use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Queries\DuplicatePropertyDetector;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('detects potential duplicate properties using location, category, +-10% area, owner, and pg_trgm Arabic address similarity', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    $newBs = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'سعيد المالك', phone: '01066778899'),
        $manager,
    );

    $original = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '160.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة 160م شارع المستشفى حي الزهور',
            ownerId: $owner->id,
            addressDetailsAr: 'شارع المستشفى الرئيسي بجوار مدرسة الزهور',
            roomsCount: 3,
            floorNumber: 4,
        ),
        $manager,
    );

    // Near-duplicate: same district, category, +-10% area (155 vs 160), similar Arabic address, same owner
    $duplicate = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '155.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ١٥٥ متر بشارع المستشفى',
            ownerId: $owner->id,
            addressDetailsAr: 'شارع المستشفى الرئيسى امام مدرسه الزهور',
            roomsCount: 3,
            floorNumber: 4,
        ),
        $manager,
    );

    // Non-duplicate: outside +-10% area (220 vs 160)
    app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '220.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة كبيرة 220م',
            addressDetailsAr: 'شارع المستشفى الرئيسي',
        ),
        $manager,
    );

    // Non-duplicate: different district
    app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $newBs->id,
            category: PropertyCategory::Apartment,
            areaSqm: '160.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ببني سويف الجديدة',
        ),
        $manager,
    );

    $candidates = app(DuplicatePropertyDetector::class)->execute($original);

    expect($candidates)->toHaveCount(1);
    expect($candidates[0]->code)->toBe($duplicate->code);
    expect($candidates[0]->confidenceScore)->toBeGreaterThanOrEqual(75);
    expect($candidates[0]->reasons)->toContain('location_category_area', 'same_owner', 'specs_match');
});
