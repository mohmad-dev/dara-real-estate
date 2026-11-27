<?php

use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\UpdatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\UpdatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\LocationType;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(RoleAndPermissionSeeder::class);
});

it('serves a valid sitemap xml containing published listings and excludes drafts', function (): void {
    $location = Location::create([
        'name_ar' => 'حي الزهور',
        'name_normalized' => 'حي الزهور',
        'slug' => 'zohour-sitemap',
        'type' => LocationType::District,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $publishedProperty = Property::create([
        'code' => 'BS-900001',
        'slug' => 'published-unit-sitemap',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $location->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '150.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'شقة منشورة في حي الزهور',
        'features' => [],
        'search_text_normalized' => 'شقة منشورة',
        'review_status' => ReviewStatus::Approved,
    ]);

    Listing::create([
        'property_id' => $publishedProperty->id,
        'offer_type' => OfferType::Sale,
        'asking_price' => '2500000.00',
        'accepts_cash' => true,
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    $draftProperty = Property::create([
        'code' => 'BS-900002',
        'slug' => 'draft-unit-sitemap',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $location->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '120.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'شقة مسودة',
        'features' => [],
        'search_text_normalized' => 'شقة مسودة',
        'review_status' => ReviewStatus::Pending,
    ]);

    Listing::create([
        'property_id' => $draftProperty->id,
        'offer_type' => OfferType::Sale,
        'asking_price' => '1800000.00',
        'accepts_cash' => true,
        'review_status' => ReviewStatus::Pending,
        'publication_status' => PublicationStatus::Draft,
    ]);

    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('application/xml');
    $response->assertSee('/sale/BS-900001/published-unit-sitemap', false);
    $response->assertDontSee('/sale/BS-900002/draft-unit-sitemap', false);
});

it('serves home page with og:image, FAQPage json-ld, and strict csp without unpkg', function (): void {
    $response = $this->get('/');

    $response->assertOk();
    $response->assertSee('property="og:image"', false);
    $response->assertSee('"@type":"FAQPage"', false);

    $csp = (string) $response->headers->get('Content-Security-Policy');
    expect($csp)->not->toContain('unpkg.com');
});

it('persists latitude and longitude via CreatePropertyAction and UpdatePropertyAction', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Manager->value);

    $location = Location::create([
        'name_ar' => 'بني سويف الجديدة',
        'name_normalized' => 'بني سويف الجديدة',
        'slug' => 'new-bs-coords',
        'type' => LocationType::City,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $created = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Villa,
            areaSqm: '320.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'فيلا بإحداثيات دقيقة',
            latitude: '29.0661000',
            longitude: '31.0978000',
        ),
        $admin,
    );

    expect($created->latitude)->toBe('29.0661000');
    expect($created->longitude)->toBe('31.0978000');

    $updated = app(UpdatePropertyAction::class)->execute(
        $created,
        new UpdatePropertyData(
            expectedVersion: $created->version,
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Villa,
            areaSqm: '320.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'فيلا بإحداثيات محدثة',
            latitude: '29.0712345',
            longitude: '31.1123456',
        ),
        $admin,
    );

    expect($updated->latitude)->toBe('29.0712345');
    expect($updated->longitude)->toBe('31.1123456');
});
