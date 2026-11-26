<?php

use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveInstallmentPlanAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveInstallmentPlanData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\InstallmentFrequency;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Exceptions\DuplicateActiveListingException;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('supports cash plus multiple installment plans on a sale listing and rejects rent installment plans', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::Developer, $location->id, PropertyCategory::Apartment, '160.00', FinishingStatus::SemiFinished, 'وحدة بالتقسيط'),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $saleListing = app(SaveListingAction::class)->execute(
        $property->refresh(),
        new SaveListingData(
            offerType: OfferType::Sale,
            askingPrice: '2500000.00',
            acceptsCash: true,
            cashPrice: '2200000.00',
            acceptsInstallments: true,
        ),
        $manager,
    );

    $plan1 = app(SaveInstallmentPlanAction::class)->execute(
        $saleListing,
        new SaveInstallmentPlanData(
            planNameAr: 'خطة 3 سنوات',
            totalPrice: '2500000.00',
            downPayment: '500000.00',
            installmentsCount: 36,
            installmentAmount: '55555.56',
            frequency: InstallmentFrequency::Monthly,
            developerOrSeller: 'شركة النيل',
            isPrimary: true,
        ),
        $manager,
    );

    $plan2 = app(SaveInstallmentPlanAction::class)->execute(
        $saleListing,
        new SaveInstallmentPlanData(
            planNameAr: 'خطة 5 سنوات',
            totalPrice: '2800000.00',
            downPayment: '600000.00',
            installmentsCount: 20,
            installmentAmount: '110000.00',
            frequency: InstallmentFrequency::Quarterly,
            developerOrSeller: 'شركة النيل',
            isPrimary: true, // promotes plan2 and demotes plan1!
            extraFees: '25000.00',
            extraFeesNotes: 'وديعة صيانة',
        ),
        $manager,
    );

    expect($plan1->refresh()->is_primary)->toBeFalse()
        ->and($plan1->remaining_balance)->toBe('2000000.00')
        ->and($plan2->is_primary)->toBeTrue()
        ->and($plan2->remaining_balance)->toBe('2200000.00')
        ->and($saleListing->activeInstallmentPlans()->count())->toBe(2);

    $rentListing = app(SaveListingAction::class)->execute(
        $property->refresh(),
        new SaveListingData(
            offerType: OfferType::Rent,
            askingPrice: '10000.00',
            acceptsCash: true,
            acceptsInstallments: false,
            rentPeriod: RentPeriod::Monthly,
        ),
        $manager,
    );

    expect(fn () => app(SaveInstallmentPlanAction::class)->execute(
        $rentListing,
        new SaveInstallmentPlanData('خطة مرفوضة', '100000.00', '10000.00', 10, '9000.00', InstallmentFrequency::Monthly, 'Seller'),
        $manager,
    ))->toThrow(InvalidStatusTransitionException::class);
});

it('prevents duplicate published listings for same offer_type while allowing historical closed listings and emits price events', function (): void {
    Event::fake([ListingPriceUpdated::class]);

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::DirectOwner, $location->id, PropertyCategory::Villa, '300.00', FinishingStatus::Finished, 'فيلا'),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $firstSale = app(SaveListingAction::class)->execute($property->refresh(), new SaveListingData(OfferType::Sale, '5000000.00'), $manager);
    $publishedSale = app(TransitionListingStatusAction::class)->execute(
        $firstSale,
        new TransitionListingStatusData(PublicationStatus::Published, $firstSale->version),
        $manager,
    );

    $secondSale = app(SaveListingAction::class)->execute($property->refresh(), new SaveListingData(OfferType::Sale, '5200000.00'), $manager);

    expect(fn () => app(TransitionListingStatusAction::class)->execute(
        $secondSale,
        new TransitionListingStatusData(PublicationStatus::Published, $secondSale->version),
        $manager,
    ))->toThrow(DuplicateActiveListingException::class);

    // Updating asking price fires ListingPriceUpdated.
    $updatedSecond = app(SaveListingAction::class)->execute(
        $property->refresh(),
        new SaveListingData(OfferType::Sale, '5350000.00', expectedVersion: $secondSale->version),
        $manager,
        $secondSale,
    );
    Event::assertDispatched(ListingPriceUpdated::class);

    // Closing the first sale listing preserves history and allows publishing the second one.
    app(TransitionListingStatusAction::class)->execute(
        $publishedSale,
        new TransitionListingStatusData(PublicationStatus::Closed, $publishedSale->version, 'Superseded'),
        $manager,
    );
    $nowPublished = app(TransitionListingStatusAction::class)->execute(
        $updatedSecond,
        new TransitionListingStatusData(PublicationStatus::Published, $updatedSecond->version),
        $manager,
    );

    expect($nowPublished->publication_status)->toBe(PublicationStatus::Published)
        ->and(Listing::query()->where('property_id', $property->id)->count())->toBe(2);
});

it('requires owner authorization and tenancy disclosure to publish a sale listing on a rented property', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::DirectOwner, $location->id, PropertyCategory::Shop, '90.00', FinishingStatus::Finished, 'محل مؤجر'),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $property->forceFill(['availability_status' => AvailabilityStatus::Rented])->save();

    $undisclosedSale = app(SaveListingAction::class)->execute(
        $property->refresh(),
        new SaveListingData(OfferType::Sale, '3000000.00', disclosesActiveTenancy: false),
        $manager,
    );

    expect(fn () => app(TransitionListingStatusAction::class)->execute(
        $undisclosedSale,
        new TransitionListingStatusData(PublicationStatus::Published, $undisclosedSale->version),
        $manager,
    ))->toThrow(InvalidStatusTransitionException::class);

    $property->forceFill(['owner_authorizes_sale_while_rented' => true])->save();
    $disclosedSale = app(SaveListingAction::class)->execute(
        $property->refresh(),
        new SaveListingData(
            offerType: OfferType::Sale,
            askingPrice: '3000000.00',
            disclosesActiveTenancy: true,
            tenancyDisclosureSummary: 'مؤجر حتى ديسمبر ٢٠٢٧ بإيجار ١٢,٠٠٠ ج.م شهريًا',
            expectedVersion: $undisclosedSale->version,
        ),
        $manager,
        $undisclosedSale,
    );

    $published = app(TransitionListingStatusAction::class)->execute(
        $disclosedSale,
        new TransitionListingStatusData(PublicationStatus::Published, $disclosedSale->version),
        $manager,
    );

    expect($published->publication_status)->toBe(PublicationStatus::Published)
        ->and(Listing::query()->publiclyVisible()->whereKey($published->id)->exists())->toBeTrue();
});
