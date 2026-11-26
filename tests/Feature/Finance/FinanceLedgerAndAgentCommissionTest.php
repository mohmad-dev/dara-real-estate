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
use App\Domains\Finance\Actions\CreateLedgerEntryAction;
use App\Domains\Finance\Actions\RecordPaymentAction;
use App\Domains\Finance\Actions\VoidLedgerEntryAction;
use App\Domains\Finance\Data\CreateLedgerEntryData;
use App\Domains\Finance\Data\RecordPaymentData;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\PaymentMethod;
use App\Domains\Finance\Events\PaymentRecorded;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Owners\Actions\CreateCommissionAgreementVersionAction;
use App\Domains\Owners\Actions\UpsertOwnerAction;
use App\Domains\Owners\Data\CreateCommissionAgreementData;
use App\Domains\Owners\Data\UpsertOwnerData;
use App\Domains\Owners\Enums\AgreementOfferType;
use App\Domains\Owners\Enums\AgreementPartyType;
use App\Domains\Owners\Enums\CommissionCalculationType;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;

function makeFinStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('auto-generates receivable and payable ledger entries on deal completion and scopes agent commission visibility', function (): void {
    $manager = makeFinStaff(UserRole::Manager);
    $finance = makeFinStaff(UserRole::Finance);
    $agentA = makeFinStaff(UserRole::Agent);
    $agentB = makeFinStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $owner = app(UpsertOwnerAction::class)->execute(new UpsertOwnerData('مالك عمولة', '01077771111'), $manager);
    app(CreateCommissionAgreementVersionAction::class)->execute(
        new CreateCommissionAgreementData(
            partyType: AgreementPartyType::Owner,
            partyId: $owner->id,
            offerType: AgreementOfferType::Sale,
            calculationType: CommissionCalculationType::Percentage,
            rateOrAmount: '2.0000',
            effectiveFrom: '2026-01-01',
            agentSplitPercent: '25.00',
        ),
        $finance,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '160.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة لقيود المالية التلقائية',
            ownerId: $owner->id,
            assignedAgentId: $agentA->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listing = app(SaveListingAction::class)->execute($property, new SaveListingData(OfferType::Sale, '1000000.00'), $manager);
    $customer = app(UpsertCustomerAction::class)->execute(new UpsertCustomerData('مشتري نهائي', '01077772222', assignedAgentId: $agentA->id), $manager);

    $deal = app(CreateDealAction::class)->execute(
        new CreateDealData($property->id, $listing->id, $customer->id, $agentA->id, PaymentMode::Cash, agreedPrice: '1000000.00'),
        $manager,
    );
    $neg = app(TransitionDealStatusAction::class)->execute($deal, new TransitionDealStatusData(DealStatus::Negotiating, $deal->version), $manager);
    $agr = app(TransitionDealStatusAction::class)->execute($neg, new TransitionDealStatusData(DealStatus::Agreed, $neg->version, '1000000.00'), $manager);
    app(CompleteDealAction::class)->execute($agr, new CompleteDealData($agr->version), $manager);

    $entries = LedgerEntry::query()->where('deal_id', $deal->id)->get()->keyBy(fn (LedgerEntry $e): string => $e->entry_type->value);

    expect($entries->has(LedgerEntryType::CommissionReceivable->value))->toBeTrue()
        ->and($entries->get(LedgerEntryType::CommissionReceivable->value)?->total_amount)->toBe('20000.00')
        ->and($entries->has(LedgerEntryType::AgentCommissionPayable->value))->toBeTrue()
        ->and($entries->get(LedgerEntryType::AgentCommissionPayable->value)?->total_amount)->toBe('5000.00')
        ->and(LedgerEntry::query()->visibleTo($agentA)->count())->toBe(1)
        ->and(LedgerEntry::query()->visibleTo($agentB)->count())->toBe(0)
        ->and(LedgerEntry::query()->visibleTo($finance)->count())->toBe(2);
});

it('records partial and full payments, enforces outstanding limits, and supports voiding unpaid expenses', function (): void {
    Event::fake([PaymentRecorded::class]);

    $finance = makeFinStaff(UserRole::Finance);
    $agent = makeFinStaff(UserRole::Agent);

    $entry = app(CreateLedgerEntryAction::class)->execute(
        new CreateLedgerEntryData(
            entryType: LedgerEntryType::PhotographyFee,
            direction: LedgerDirection::Inflow,
            description: 'رسوم باقة تصوير احترافية للمالك',
            totalAmount: '1500.00',
        ),
        $finance,
    );

    expect(fn () => app(RecordPaymentAction::class)->execute(
        $entry,
        new RecordPaymentData('500.00', PaymentMethod::Cash),
        $agent,
    ))->toThrow(AuthorizationException::class);

    // Partial payment via InstaPay
    app(RecordPaymentAction::class)->execute(
        $entry,
        new RecordPaymentData('1000.00', PaymentMethod::InstaPay, referenceNumber: 'INSTA-9901'),
        $finance,
    );

    $entry->refresh();
    expect($entry->status)->toBe(LedgerEntryStatus::PartiallyPaid)
        ->and($entry->paid_amount)->toBe('1000.00')
        ->and($entry->outstanding_amount)->toBe('500.00');

    // Overpayment blocked
    expect(fn () => app(RecordPaymentAction::class)->execute(
        $entry,
        new RecordPaymentData('600.00', PaymentMethod::Cash),
        $finance,
    ))->toThrow(InvalidArgumentException::class);

    // Final settlement via Vodafone Cash -> Paid
    app(RecordPaymentAction::class)->execute(
        $entry,
        new RecordPaymentData('500.00', PaymentMethod::VodafoneCash, referenceNumber: 'VFC-123'),
        $finance,
    );

    $entry->refresh();
    expect($entry->status)->toBe(LedgerEntryStatus::Paid)
        ->and($entry->paid_amount)->toBe('1500.00')
        ->and($entry->outstanding_amount)->toBe('0.00');

    Event::assertDispatched(PaymentRecorded::class);

    // Cannot void entry with payments
    expect(fn () => app(VoidLedgerEntryAction::class)->execute($entry, $finance))
        ->toThrow(InvalidArgumentException::class);

    // Unpaid operating expense can be voided cleanly
    $expense = app(CreateLedgerEntryAction::class)->execute(
        new CreateLedgerEntryData(
            entryType: LedgerEntryType::OperatingExpense,
            direction: LedgerDirection::Outflow,
            description: 'مصروف تسويق ملغي',
            totalAmount: '400.00',
        ),
        $finance,
    );

    $voided = app(VoidLedgerEntryAction::class)->execute($expense, $finance);
    expect($voided->status)->toBe(LedgerEntryStatus::Void);
});
