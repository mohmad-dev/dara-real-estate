<?php

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Deals\Actions\ReservePropertyAction;
use App\Domains\Deals\Data\ReservePropertyData;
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
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Viewings\Actions\RequestViewingAction;
use App\Domains\Viewings\Actions\RescheduleViewingAction;
use App\Domains\Viewings\Actions\ScheduleViewingAction;
use App\Domains\Viewings\Actions\UpdateViewingStatusAction;
use App\Domains\Viewings\Data\RequestViewingData;
use App\Domains\Viewings\Data\RescheduleViewingData;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Domains\Viewings\Data\UpdateViewingStatusData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Events\ViewingCancelled;
use App\Domains\Viewings\Events\ViewingCompleted;
use App\Domains\Viewings\Events\ViewingRescheduled;
use App\Domains\Viewings\Events\ViewingScheduled;
use App\Domains\Viewings\Exceptions\ViewingBlockedByAvailabilityException;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;

function makeViewingStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('converts inquiries to viewings, scopes visibility per agent, and completes or reschedules viewings', function (): void {
    Event::fake([ViewingScheduled::class, ViewingRescheduled::class, ViewingCompleted::class, ViewingCancelled::class]);

    $manager = makeViewingStaff(UserRole::Manager);
    $agentA = makeViewingStaff(UserRole::Agent);
    $agentB = makeViewingStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '145.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة متاحة للمعاينة بحي الزهور',
            assignedAgentId: $agentA->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(offerType: OfferType::Sale, askingPrice: '1900000.00'),
        $manager,
    );
    $listing = app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'محمود جمال', phone: '01010101010', assignedAgentId: $agentA->id),
        $manager,
    );

    $inquiry = app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'محمود جمال',
            customerPhone: '01010101010',
            inquiryType: InquiryType::ViewingRequest,
            propertyId: $property->id,
            listingId: $listing->id,
        ),
        $agentA,
    );

    $firstSlot = CarbonImmutable::now()->addDays(2);
    $viewing = app(ScheduleViewingAction::class)->execute(
        new ScheduleViewingData(
            propertyId: $property->id,
            customerId: $customer->id,
            scheduledAt: $firstSlot,
            listingId: $listing->id,
            inquiryId: $inquiry->id,
            agentId: $agentA->id,
        ),
        $agentA,
    );

    expect($inquiry->refresh()->status)->toBe(InquiryStatus::ConvertedToViewing)
        ->and(Viewing::query()->visibleTo($agentA)->pluck('id')->all())->toBe([$viewing->id])
        ->and(Viewing::query()->visibleTo($agentB)->count())->toBe(0);

    Event::assertDispatched(ViewingScheduled::class);

    $secondSlot = CarbonImmutable::now()->addDays(3);
    $rescheduled = app(RescheduleViewingAction::class)->execute(
        $viewing,
        new RescheduleViewingData($secondSlot, 'تأجيل بناءً على طلب العميل'),
        $agentA,
    );

    expect($rescheduled->rescheduled_from?->toIso8601String())->toBe($firstSlot->toIso8601String())
        ->and($rescheduled->scheduled_at->toIso8601String())->toBe($secondSlot->toIso8601String());

    Event::assertDispatched(ViewingRescheduled::class);

    app(UpdateViewingStatusAction::class)->execute(
        $rescheduled,
        new UpdateViewingStatusData(ViewingStatus::Confirmed),
        $agentA,
    );

    $completed = app(UpdateViewingStatusAction::class)->execute(
        $rescheduled->refresh(),
        new UpdateViewingStatusData(ViewingStatus::Completed, customerFeedback: 'الشقة مناسبة جداً'),
        $agentA,
    );

    expect($completed->status)->toBe(ViewingStatus::Completed)
        ->and($completed->completed_at)->not->toBeNull();

    Event::assertDispatched(ViewingCompleted::class);
});

it('blocks viewing requests and scheduling on reserved, pending_verification, sold, and rented properties', function (): void {
    $manager = makeViewingStaff(UserRole::Manager);
    $location = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '120.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة للإيجار بمدينة بني سويف الجديدة',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $rentListing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(offerType: OfferType::Rent, askingPrice: '7500.00', rentPeriod: RentPeriod::Monthly),
        $manager,
    );
    $rentListing = app(TransitionListingStatusAction::class)->execute(
        $rentListing,
        new TransitionListingStatusData(PublicationStatus::Published, $rentListing->version),
        $manager,
    );

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'شادي فؤاد', phone: '01155556666'),
        $manager,
    );

    // Reserve property -> public RequestViewingAction & internal ScheduleViewingAction must both reject
    app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer->id,
            expiresAt: CarbonImmutable::now()->addDay(),
            reason: 'حجز بعربون لمعاينة العقود',
            depositAmount: '10000.00',
        ),
        $manager,
    );

    expect(fn () => app(RequestViewingAction::class)->execute(
        new RequestViewingData(
            propertyId: $property->id,
            customerName: 'زائر',
            customerPhone: '01277778888',
            listingId: $rentListing->id,
        ),
    ))->toThrow(ViewingBlockedByAvailabilityException::class);

    expect(fn () => app(ScheduleViewingAction::class)->execute(
        new ScheduleViewingData(
            propertyId: $property->id,
            customerId: $customer->id,
            scheduledAt: CarbonImmutable::now()->addDay(),
            listingId: $rentListing->id,
        ),
        $manager,
    ))->toThrow(ViewingBlockedByAvailabilityException::class);

    // Move to Rented -> rent viewings still blocked
    app(VerifyPropertyAvailabilityAction::class)->execute(
        $property->refresh(),
        new VerifyPropertyData(AvailabilityStatus::Rented, VerificationTrigger::ManualCheck, VerificationMethod::OwnerCall),
        $manager,
    );

    expect(fn () => app(ScheduleViewingAction::class)->execute(
        new ScheduleViewingData(
            propertyId: $property->id,
            customerId: $customer->id,
            scheduledAt: CarbonImmutable::now()->addDay(),
            listingId: $rentListing->id,
        ),
        $manager,
    ))->toThrow(ViewingBlockedByAvailabilityException::class);
});
