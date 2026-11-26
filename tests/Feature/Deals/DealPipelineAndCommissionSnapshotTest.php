<?php

use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Deals\Actions\CompleteDealAction;
use App\Domains\Deals\Actions\CreateDealAction;
use App\Domains\Deals\Actions\TransitionDealStatusAction;
use App\Domains\Deals\Data\CompleteDealData;
use App\Domains\Deals\Data\CreateDealData;
use App\Domains\Deals\Data\TransitionDealStatusData;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Events\DealCompleted;
use App\Domains\Deals\Events\DealCreated;
use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Actions\SaveExternalBrokerAction;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;

function makeDealStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('preserves immutable commission snapshots even if agreement versions change later and closes sale listings on completion', function (): void {
    Event::fake([DealCreated::class, DealCompleted::class]);

    $manager = makeDealStaff(UserRole::Manager);
    $finance = makeDealStaff(UserRole::Finance);
    $agent = makeDealStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'عادل شوقي', phone: '01088881111'),
        $manager,
    );

    $broker = app(SaveExternalBrokerAction::class)->execute(
        new SaveExternalBrokerData(name: 'وسيط شريك', phone: '01088882222'),
        $manager,
    );

    // Owner commission agreement v1: 2.5% with 30% agent split
    $agreementV1 = app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '2.5000',
            effectiveFrom: '2026-01-01',
            agentSplitPercent: '30.00',
        ),
        $finance,
    );

    // External broker agreement v1: fixed 15,000 EGP
    app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::ExternalBroker,
            partyId: $broker->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Fixed,
            rateOrAmount: '15000.0000',
            effectiveFrom: '2026-01-01',
        ),
        $finance,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::ExternalBroker,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '180.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ١٨٠م بحي الزهور',
            ownerId: $owner->id,
            externalBrokerId: $broker->id,
            assignedAgentId: $agent->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(offerType: OfferType::Sale, askingPrice: '2000000.00'),
        $manager,
    );
    $listing = app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'شريف رمزي', phone: '01188883333', assignedAgentId: $agent->id),
        $manager,
    );

    $deal = app(CreateDealAction::class)->execute(
        new CreateDealData(
            propertyId: $property->id,
            listingId: $listing->id,
            customerId: $customer->id,
            assignedAgentId: $agent->id,
            paymentMode: PaymentMode::Cash,
        ),
        $manager,
    );

    expect($deal->code)->toBe('DL-000001')
        ->and($deal->commission_agreement_id)->toBe($agreementV1->id);

    Event::assertDispatched(DealCreated::class);

    // Finance changes owner agreement in v2 to 5% (with 50% agent split) — MUST NOT affect existing deal snapshot!
    app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '5.0000',
            effectiveFrom: '2026-06-01',
            agentSplitPercent: '50.00',
        ),
        $finance,
    );

    // Stale optimistic lock check
    expect(fn () => app(TransitionDealStatusAction::class)->execute(
        $deal,
        new TransitionDealStatusData(DealStatus::Negotiating, expectedVersion: 99),
        $manager,
    ))->toThrow(StaleVersionException::class);

    $negotiating = app(TransitionDealStatusAction::class)->execute(
        $deal,
        new TransitionDealStatusData(DealStatus::Negotiating, expectedVersion: $deal->version),
        $manager,
    );

    $agreed = app(TransitionDealStatusAction::class)->execute(
        $negotiating,
        new TransitionDealStatusData(DealStatus::Agreed, expectedVersion: $negotiating->version, agreedPrice: '2200000.00'),
        $manager,
    );

    $completed = app(CompleteDealAction::class)->execute(
        $agreed,
        new CompleteDealData(expectedVersion: $agreed->version),
        $manager,
    );

    // Must still use v1 (2.5% of 2,200,000 = 55,000 EGP; 30% agent split = 16,500 EGP; broker = 15,000 EGP)
    expect($completed->pipeline_status)->toBe(DealStatus::Completed)
        ->and($completed->commission_snapshot['agreement_version'])->toBe(1)
        ->and($completed->commission_snapshot['total_commission'])->toBe('55000.00')
        ->and($completed->commission_snapshot['agent_commission'])->toBe('16500.00')
        ->and($completed->commission_snapshot['broker_commission'])->toBe('15000.00')
        ->and($property->refresh()->availability_status)->toBe(AvailabilityStatus::Sold)
        ->and($listing->refresh()->publication_status)->toBe(PublicationStatus::Closed);

    Event::assertDispatched(DealCompleted::class);
});

it('handles rental completion by closing rent listing and hiding undisclosed sale listing while keeping disclosed sale listing live', function (): void {
    $manager = makeDealStaff(UserRole::Manager);
    $agent = makeDealStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    // Case 1: Undisclosed sale listing gets hidden on rent deal completion
    $prop1 = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'وحدة بدون إفصاح إيجار',
            assignedAgentId: $agent->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($prop1, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $sale1 = app(SaveListingAction::class)->execute($prop1, new SaveListingData(OfferType::Sale, '1500000.00'), $manager);
    $sale1 = app(TransitionListingStatusAction::class)->execute($sale1, new TransitionListingStatusData(PublicationStatus::Published, $sale1->version), $manager);

    $rent1 = app(SaveListingAction::class)->execute($prop1, new SaveListingData(OfferType::Rent, '8000.00', rentPeriod: RentPeriod::Monthly), $manager);
    $rent1 = app(TransitionListingStatusAction::class)->execute($rent1, new TransitionListingStatusData(PublicationStatus::Published, $rent1->version), $manager);

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'مستأجر أول', phone: '01233339999', assignedAgentId: $agent->id),
        $manager,
    );

    $deal1 = app(CreateDealAction::class)->execute(
        new CreateDealData($prop1->id, $rent1->id, $customer->id, $agent->id, PaymentMode::Rent),
        $manager,
    );
    $neg1 = app(TransitionDealStatusAction::class)->execute($deal1, new TransitionDealStatusData(DealStatus::Negotiating, $deal1->version), $manager);
    $agr1 = app(TransitionDealStatusAction::class)->execute($neg1, new TransitionDealStatusData(DealStatus::Agreed, $neg1->version, '8000.00'), $manager);
    app(CompleteDealAction::class)->execute($agr1, new CompleteDealData($agr1->version), $manager);

    expect($prop1->refresh()->availability_status)->toBe(AvailabilityStatus::Rented)
        ->and($rent1->refresh()->publication_status)->toBe(PublicationStatus::Closed)
        ->and($sale1->refresh()->publication_status)->toBe(PublicationStatus::Hidden);

    // Case 2: Authorized + disclosed sale listing stays published on rent completion
    $prop2 = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'وحدة بإفصاح إيجار معتمد',
            assignedAgentId: $agent->id,
            ownerAuthorizesSaleWhileRented: true,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($prop2, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $sale2 = app(SaveListingAction::class)->execute(
        $prop2,
        new SaveListingData(
            offerType: OfferType::Sale,
            askingPrice: '1600000.00',
            disclosesActiveTenancy: true,
            tenancyDisclosureSummary: 'مؤجرة حتى ديسمبر 2027 والمستأجر يلتزم بالعقد.',
        ),
        $manager,
    );
    $sale2 = app(TransitionListingStatusAction::class)->execute($sale2, new TransitionListingStatusData(PublicationStatus::Published, $sale2->version), $manager);

    $rent2 = app(SaveListingAction::class)->execute($prop2, new SaveListingData(OfferType::Rent, '8500.00', rentPeriod: RentPeriod::Monthly), $manager);
    $rent2 = app(TransitionListingStatusAction::class)->execute($rent2, new TransitionListingStatusData(PublicationStatus::Published, $rent2->version), $manager);

    $deal2 = app(CreateDealAction::class)->execute(
        new CreateDealData($prop2->id, $rent2->id, $customer->id, $agent->id, PaymentMode::Rent),
        $manager,
    );
    $neg2 = app(TransitionDealStatusAction::class)->execute($deal2, new TransitionDealStatusData(DealStatus::Negotiating, $deal2->version), $manager);
    $agr2 = app(TransitionDealStatusAction::class)->execute($neg2, new TransitionDealStatusData(DealStatus::Agreed, $neg2->version, '8500.00'), $manager);
    app(CompleteDealAction::class)->execute($agr2, new CompleteDealData($agr2->version), $manager);

    expect($prop2->refresh()->availability_status)->toBe(AvailabilityStatus::Rented)
        ->and($rent2->refresh()->publication_status)->toBe(PublicationStatus::Closed)
        ->and($sale2->refresh()->publication_status)->toBe(PublicationStatus::Published);
});
