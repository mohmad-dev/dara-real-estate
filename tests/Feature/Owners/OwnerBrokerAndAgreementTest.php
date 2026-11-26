<?php

use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Actions\LogOwnerCommunicationAction;
use App\Domains\Owners\Actions\SaveExternalBrokerAction;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Data\LogOwnerCommunicationData;
use App\Domains\Owners\Data\SaveExternalBrokerData;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Owners\Enums\CommunicationChannel;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Models\ExternalBroker;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerCommunication;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

function makeOwnerActor(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('deduplicates owners by normalized Egyptian phone hash and keeps raw phones hidden', function (): void {
    $manager = makeOwnerActor(UserRole::Manager);

    $first = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(
            name: 'أحمد محمود',
            phone: '01012345678',
            ownerType: OwnerType::Individual,
        ),
        $manager,
    );

    $second = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(
            name: 'أحمد محمود حسن',
            phone: '+20 ١٠١٢٣٤٥٦٧٨',
            ownerType: OwnerType::Representative,
        ),
        $manager,
    );

    expect($second->id)->toBe($first->id)
        ->and($second->name)->toBe('أحمد محمود حسن')
        ->and($second->maskedPhone())->toContain('•••••')
        ->and($second->toArray())->not->toHaveKey('phone_encrypted')
        ->and($second->toArray())->not->toHaveKey('phone_hash');

    $logged = Activity::query()->where('subject_id', $second->id)->where('subject_type', Owner::class)->latest('id')->first();
    expect(json_encode($logged?->properties?->toArray()))->not->toContain('1012345678');
});

it('enforces owner visibility scopes and phone reveal / communication permissions for agents', function (): void {
    $manager = makeOwnerActor(UserRole::Manager);
    $assignedAgent = makeOwnerActor(UserRole::Agent);
    $otherAgent = makeOwnerActor(UserRole::Agent);

    $assignedOwner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(
            name: 'مالك مخصص',
            phone: '01112345678',
            assignedAgentId: $assignedAgent->id,
        ),
        $manager,
    );

    $unassignedOwner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(
            name: 'مالك غير مخصص',
            phone: '01212345678',
        ),
        $manager,
    );

    expect(Owner::query()->visibleTo($assignedAgent)->pluck('id')->all())->toBe([$assignedOwner->id])
        ->and(Owner::query()->visibleTo($otherAgent)->pluck('id')->all())->toBe([])
        ->and(Owner::query()->visibleTo($manager)->count())->toBe(2)
        ->and($assignedAgent->can('revealPhone', $assignedOwner))->toBeTrue()
        ->and($assignedAgent->can('revealPhone', $unassignedOwner))->toBeFalse();

    $communication = app(LogOwnerCommunicationAction::class)->execute(
        new LogOwnerCommunicationData(
            ownerId: $assignedOwner->id,
            channel: CommunicationChannel::Call,
            summary: 'تم التواصل لتأكيد السعر ومواعيد المعاينة.',
        ),
        $assignedAgent,
    );

    expect($communication)->toBeInstanceOf(OwnerCommunication::class)
        ->and($communication->user_id)->toBe($assignedAgent->id);

    expect(fn () => app(LogOwnerCommunicationAction::class)->execute(
        new LogOwnerCommunicationData(
            ownerId: $unassignedOwner->id,
            channel: CommunicationChannel::Call,
            summary: 'محاولة غير مصرح بها',
        ),
        $assignedAgent,
    ))->toThrow(AuthorizationException::class);
});

it('creates immutable versioned commission agreements and deactivates superseded versions', function (): void {
    $finance = makeOwnerActor(UserRole::Finance);
    $manager = makeOwnerActor(UserRole::Manager);
    $agent = makeOwnerActor(UserRole::Agent);

    $owner = app(UpsertOwnerAction::class)->execute(
        new UpsertOwnerData(name: 'شركة النيل', phone: '01512345678', ownerType: OwnerType::Company),
        $manager,
    );

    $v1 = app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '2.5000',
            effectiveFrom: '2026-01-01',
            agentSplitPercent: '35.00',
        ),
        $finance,
    );

    $v2 = app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '2.0000',
            effectiveFrom: '2026-06-01',
            agentSplitPercent: '40.00',
        ),
        $finance,
    );

    $v1->refresh();

    expect($v1->version_number)->toBe(1)
        ->and($v1->is_active)->toBeFalse()
        ->and($v1->effective_to?->toDateString())->toBe('2026-05-31')
        ->and($v2->version_number)->toBe(2)
        ->and($v2->is_active)->toBeTrue()
        ->and($finance->can('update', $v2))->toBeFalse();

    expect(fn () => app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '150.0000',
            effectiveFrom: '2026-07-01',
        ),
        $finance,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Rent,
            calculationType: CommissionCalculationType::RentMonths,
            rateOrAmount: '1.0000',
            effectiveFrom: '2026-07-01',
        ),
        $agent,
    ))->toThrow(AuthorizationException::class);
});

it('manages external brokers and links them cleanly to properties', function (): void {
    $manager = makeOwnerActor(UserRole::Manager);
    $agent = makeOwnerActor(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $broker = app(SaveExternalBrokerAction::class)->execute(
        new SaveExternalBrokerData(
            name: 'كريم عاطف',
            phone: '01099887766',
            companyName: 'مكتب الواحة العقاري',
        ),
        $manager,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::ExternalBroker,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '140.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة بالتعاون مع وسيط خارجي',
            externalBrokerId: $broker->id,
        ),
        $manager,
    );

    expect($property->externalBroker?->id)->toBe($broker->id)
        ->and($broker->maskedPhone())->toContain('•••••')
        ->and(ExternalBroker::query()->visibleTo($manager)->pluck('id')->all())->toContain($broker->id);

    expect(fn () => app(SaveExternalBrokerAction::class)->execute(
        new SaveExternalBrokerData(name: 'محاولة تكرار', phone: '01099887766'),
        $manager,
    ))->toThrow(InvalidArgumentException::class);

    expect(fn () => app(SaveExternalBrokerAction::class)->execute(
        new SaveExternalBrokerData(name: 'غير مصرح', phone: '01099887755'),
        $agent,
    ))->toThrow(AuthorizationException::class);
});
