<?php

use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Actions\UpdatePropertyAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Data\UpdatePropertyData;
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
use App\Domains\Properties\Events\PropertyApproved;
use App\Domains\Properties\Events\PropertySubmitted;
use App\Domains\Properties\Exceptions\InvalidStatusTransitionException;
use App\Domains\Properties\Exceptions\StaleVersionException;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;

function createStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('generates sequential BS codes and normalizes Arabic search fields', function (): void {
    Event::fake([PropertySubmitted::class]);
    $agent = createStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $first = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة ألترا سوبر لوكس بحي الزهور ١٥٠م',
            addressDetailsAr: 'شارع الأزهري أمام المدرسة',
        ),
        $agent,
    );

    $second = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Villa,
            areaSqm: '320.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'فيلا مستقلة',
        ),
        $agent,
    );

    expect($first->code)->toBe('BS-000001')
        ->and($second->code)->toBe('BS-000002')
        ->and($first->review_status)->toBe(ReviewStatus::Pending)
        ->and($first->availability_status)->toBe(AvailabilityStatus::Available)
        ->and($first->address_normalized)->toContain('الازهري امام المدرسه')
        ->and($first->search_text_normalized)->toContain('150م');

    Event::assertDispatched(PropertySubmitted::class, 2);
});

it('enforces optimistic locking and preserves last_verified_at when updating details', function (): void {
    $admin = createStaff(UserRole::Admin);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '120.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة للبيع',
        ),
        $admin,
    );

    $approved = app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $admin);
    $verifiedAt = $approved->last_verified_at;
    $dueAt = $approved->verification_due_at;

    $updated = app(UpdatePropertyAction::class)->execute(
        $approved,
        new UpdatePropertyData(
            expectedVersion: $approved->version,
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '125.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة معدلة للبيع',
        ),
        $admin,
    );

    expect($updated->version)->toBe($approved->version + 1)
        ->and($updated->last_verified_at?->toIso8601String())->toBe($verifiedAt?->toIso8601String())
        ->and($updated->verification_due_at?->toIso8601String())->toBe($dueAt?->toIso8601String());

    expect(fn () => app(UpdatePropertyAction::class)->execute(
        $updated,
        new UpdatePropertyData(
            expectedVersion: $approved->version, // stale!
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'تعديل متعارض',
        ),
        $admin,
    ))->toThrow(StaleVersionException::class);
});

it('tracks 30-day verification history, forbids reserved->available directly, and never auto-hides overdue listings', function (): void {
    Event::fake([PropertyApproved::class]);
    $manager = createStaff(UserRole::Manager);
    $agent = createStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '140.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة للتحقق الدوري',
            assignedAgentId: $agent->id,
        ),
        $agent,
    );

    $approved = app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    expect($approved->verifications()->count())->toBe(1)
        ->and($approved->needsVerification())->toBeFalse();

    $listing = app(SaveListingAction::class)->execute(
        $approved,
        new SaveListingData(OfferType::Sale, '1500000.00'),
        $manager,
    );
    $published = app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    // Simulate 31 days passing without verification: flagged internally, NEVER auto-hidden.
    $approved->forceFill([
        'last_verified_at' => now()->subDays(31),
        'verification_due_at' => now()->subDay(),
    ])->save();

    $approved->refresh();
    $published->refresh();

    expect($approved->needsVerification())->toBeTrue()
        ->and(Property::query()->needsVerification()->whereKey($approved->id)->exists())->toBeTrue()
        ->and($published->publication_status)->toBe(PublicationStatus::Published);

    // Reserved property cannot go directly to available via VerifyPropertyAvailabilityAction.
    $approved->forceFill(['availability_status' => AvailabilityStatus::Reserved])->save();

    expect(fn () => app(VerifyPropertyAvailabilityAction::class)->execute(
        $approved,
        new VerifyPropertyData(AvailabilityStatus::Available, VerificationTrigger::PostReservationRelease, VerificationMethod::OwnerCall),
        $agent,
    ))->toThrow(InvalidStatusTransitionException::class);

    // Once released to pending_verification, agent can verify and restore available.
    $approved->forceFill(['availability_status' => AvailabilityStatus::PendingVerification])->save();
    $verified = app(VerifyPropertyAvailabilityAction::class)->execute(
        $approved,
        new VerifyPropertyData(AvailabilityStatus::Available, VerificationTrigger::PostReservationRelease, VerificationMethod::OwnerCall, 'المالك أكد التوافر'),
        $agent,
    );

    expect($verified->availability_status)->toBe(AvailabilityStatus::Available)
        ->and($verified->verified_by_user_id)->toBe($agent->id)
        ->and($verified->needsVerification())->toBeFalse()
        ->and($verified->verifications()->count())->toBe(2);
});

it('scopes property visibility per role server-side', function (): void {
    $manager = createStaff(UserRole::Manager);
    $agentA = createStaff(UserRole::Agent);
    $agentB = createStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $pendingA = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::StaffAgent, $location->id, PropertyCategory::Apartment, '100.00', FinishingStatus::Finished, 'خاص بـ A'),
        $agentA,
    );

    $publishedB = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::StaffAgent, $location->id, PropertyCategory::Apartment, '110.00', FinishingStatus::Finished, 'منشور لـ B'),
        $agentB,
    );
    app(ReviewPropertyAction::class)->execute($publishedB, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listingB = app(SaveListingAction::class)->execute($publishedB->refresh(), new SaveListingData(OfferType::Sale, '1100000.00'), $manager);
    app(TransitionListingStatusAction::class)->execute($listingB, new TransitionListingStatusData(PublicationStatus::Published, $listingB->version), $manager);

    expect(Property::query()->visibleTo($manager)->count())->toBe(2)
        ->and(Property::query()->visibleTo($agentA)->orderBy('id')->pluck('id')->all())->toBe([$pendingA->id, $publishedB->id])
        ->and(Property::query()->visibleTo($agentB)->pluck('id')->all())->toBe([$publishedB->id])
        ->and($agentB->can('view', $pendingA))->toBeFalse()
        ->and($agentA->can('view', $publishedB))->toBeTrue()
        ->and($agentA->can('approve', $pendingA))->toBeFalse();
});
