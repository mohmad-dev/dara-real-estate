<?php

use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Deals\Actions\CancelReservationAction;
use App\Domains\Deals\Actions\ExpireReservationsAction;
use App\Domains\Deals\Actions\ReservePropertyAction;
use App\Domains\Deals\Data\CancelReservationData;
use App\Domains\Deals\Data\ReservePropertyData;
use App\Domains\Deals\Enums\ReservationStatus;
use App\Domains\Deals\Events\PropertyReserved;
use App\Domains\Deals\Events\ReservationReleased;
use App\Domains\Deals\Exceptions\PropertyAlreadyReservedException;
use App\Domains\Deals\Models\Reservation;
use App\Domains\Deals\Models\ReservationHistory;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\VerifyPropertyAvailabilityAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\VerifyPropertyData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Enums\VerificationMethod;
use App\Domains\Properties\Enums\VerificationTrigger;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

function makeResStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('prevents concurrent or duplicate active reservations via action locking and PG partial unique index', function (): void {
    Event::fake([PropertyReserved::class]);

    $manager = makeResStaff(UserRole::Manager);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '155.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة حجز حصري',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    $customer1 = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('عميل أول', '01012340001'), $manager);
    $customer2 = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('عميل ثانٍ', '01012340002'), $manager);

    $reservation = app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer1->id,
            expiresAt: CarbonImmutable::now()->addHours(48),
            reason: 'عربون حجز مبدئي',
            depositAmount: '25000.00',
        ),
        $manager,
    );

    Event::assertDispatched(PropertyReserved::class);

    expect($property->refresh()->availability_status)->toBe(AvailabilityStatus::Reserved)
        ->and(ReservationHistory::query()->where('reservation_id', $reservation->id)->count())->toBe(1);

    expect(fn () => app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer2->id,
            expiresAt: CarbonImmutable::now()->addHours(24),
            reason: 'محاولة حجز ثانية متزامنة',
        ),
        $manager,
    ))->toThrow(PropertyAlreadyReservedException::class);

    // Direct DB insert also blocked by PostgreSQL partial unique index reservations_one_active_per_property
    expect(fn () => DB::table('reservations')->insert([
        'property_id' => $property->id,
        'customer_id' => $customer2->id,
        'created_by_user_id' => $manager->id,
        'deposit_amount' => '1000.00',
        'status' => 'active',
        'reason' => 'Bypass attempt',
        'expires_at' => now()->addDay(),
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

it('moves property to pending_verification on cancellation or expiration until explicitly verified', function (): void {
    Event::fake([ReservationReleased::class]);

    $manager = makeResStaff(UserRole::Manager);
    $location = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة لاختبار إلغاء وانتهاء الحجز',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $customer = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('عميل حجز', '01198765432'), $manager);

    $reservation = app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer->id,
            expiresAt: CarbonImmutable::now()->addDays(2),
            reason: 'حجز لمراجعة التمويل',
            depositAmount: '15000.00',
        ),
        $manager,
    );

    $cancelled = app(CancelReservationAction::class)->execute(
        $reservation,
        new CancelReservationData('تراجع العميل عن التمويل.'),
        $manager,
    );

    expect($cancelled->status)->toBe(ReservationStatus::Cancelled)
        ->and($property->refresh()->availability_status)->toBe(AvailabilityStatus::PendingVerification)
        ->and(ReservationHistory::query()->where('reservation_id', $cancelled->id)->count())->toBe(2);

    Event::assertDispatched(ReservationReleased::class);

    // Must NOT allow new reservation while pending_verification
    expect(fn () => app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer->id,
            expiresAt: CarbonImmutable::now()->addDays(2),
            reason: 'حجز قبل التحقق',
        ),
        $manager,
    ))->toThrow(PropertyAlreadyReservedException::class);

    // Explicit verification restores Available -> allows next reservation, then test ExpireReservationsAction
    app(VerifyPropertyAvailabilityAction::class)->execute(
        $property->refresh(),
        new VerifyPropertyData(AvailabilityStatus::Available, VerificationTrigger::PostReservationRelease, VerificationMethod::OwnerCall),
        $manager,
    );

    $second = app(ReservePropertyAction::class)->execute(
        new ReservePropertyData(
            propertyId: $property->id,
            customerId: $customer->id,
            expiresAt: CarbonImmutable::now()->addHours(1),
            reason: 'حجز ثانٍ سينتهي تلقائياً',
        ),
        $manager,
    );

    $this->travel(2)->hours();

    $expiredCount = app(ExpireReservationsAction::class)->execute();

    expect($expiredCount)->toBe(1)
        ->and($second->refresh()->status)->toBe(ReservationStatus::Expired)
        ->and($property->refresh()->availability_status)->toBe(AvailabilityStatus::PendingVerification);
});
