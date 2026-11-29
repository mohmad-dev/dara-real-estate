<?php

use App\Domains\Properties\Actions\MatchListingsAction;
use App\Domains\Properties\Data\MatchListingsData;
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

it('ranks exact goal, budget, and district matches first and falls back smartly', function (): void {
    $zohour = Location::create([
        'name_ar' => 'حي الزهور',
        'name_normalized' => 'حي الزهور',
        'slug' => 'zohour-match',
        'type' => LocationType::District,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $moqbel = Location::create([
        'name_ar' => 'مقبل',
        'name_normalized' => 'مقبل',
        'slug' => 'moqbel-match',
        'type' => LocationType::District,
        'is_active' => true,
        'sort_order' => 2,
    ]);

    $exactProp = Property::create([
        'code' => 'BS-810001',
        'slug' => 'exact-zohour-sale',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $zohour->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '150.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'شقة مطابقة في الزهور',
        'features' => [],
        'search_text_normalized' => 'شقة مطابقة',
        'review_status' => ReviewStatus::Approved,
        'last_verified_at' => now(),
    ]);

    Listing::create([
        'property_id' => $exactProp->id,
        'offer_type' => OfferType::Sale,
        'asking_price' => '1800000.00',
        'accepts_cash' => true,
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    $otherProp = Property::create([
        'code' => 'BS-810002',
        'slug' => 'other-moqbel-rent',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $moqbel->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '120.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'شقة إيجار في مقبل',
        'features' => [],
        'search_text_normalized' => 'شقة إيجار',
        'review_status' => ReviewStatus::Approved,
    ]);

    Listing::create([
        'property_id' => $otherProp->id,
        'offer_type' => OfferType::Rent,
        'asking_price' => '12000.00',
        'accepts_cash' => false,
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now()->subHour(),
    ]);

    $exactResults = app(MatchListingsAction::class)->execute(new MatchListingsData(
        goal: 'buy',
        maxBudget: 2000000,
        locationId: $zohour->id,
        limit: 3,
    ));

    expect($exactResults)->toHaveCount(2);
    expect($exactResults[0]->listing->property->code)->toBe('BS-810001');
    expect($exactResults[0]->isExact)->toBeTrue();
    expect($exactResults[0]->matchPercent)->toBe(99);

    $fallbackResults = app(MatchListingsAction::class)->execute(new MatchListingsData(
        goal: 'installment',
        maxBudget: 500000,
        locationId: $moqbel->id,
        limit: 3,
    ));

    expect($fallbackResults)->toHaveCount(2);
    expect($fallbackResults[0]->isExact)->toBeFalse();
});

it('serves /api/v1/listings/match and renders the matcher modal on home page', function (): void {
    $location = Location::create([
        'name_ar' => 'بني سويف الجديدة',
        'name_normalized' => 'بني سويف الجديدة',
        'slug' => 'new-bs-match-api',
        'type' => LocationType::City,
        'is_active' => true,
        'sort_order' => 1,
    ]);

    $prop = Property::create([
        'code' => 'BS-810003',
        'slug' => 'api-match-unit',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $location->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '140.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'وحدة اختبار التطابق',
        'features' => [],
        'search_text_normalized' => 'وحدة اختبار',
        'review_status' => ReviewStatus::Approved,
    ]);

    Listing::create([
        'property_id' => $prop->id,
        'offer_type' => OfferType::Sale,
        'asking_price' => '1500000.00',
        'accepts_cash' => true,
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    $apiResponse = $this->getJson('/api/v1/listings/match?goal=buy&max_budget=2000000');
    $apiResponse->assertOk()
        ->assertJsonStructure([
            'data' => [['match_percent', 'is_exact', 'reasons', 'listing']],
            'meta' => ['has_exact_match', 'whatsapp_url'],
        ]);

    $homeResponse = $this->get('/');
    $homeResponse->assertOk()
        ->assertSee('open-dara-matcher', false)
        ->assertSee(__('public.matcher.trigger_button'), false);
});
