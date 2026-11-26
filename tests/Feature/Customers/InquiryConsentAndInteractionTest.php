<?php

use App\Domains\Customers\Actions\CompleteFollowUpAction;
use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Actions\LogCustomerInteractionAction;
use App\Domains\Customers\Actions\UpdateInquiryStatusAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Data\LogCustomerInteractionData;
use App\Domains\Customers\Data\UpdateInquiryStatusData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\ConsentPurpose;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Events\FollowUpScheduled;
use App\Domains\Customers\Events\InquiryAssigned;
use App\Domains\Customers\Events\InquiryReceived;
use App\Domains\Customers\Models\ConsentRecord;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Event;

function makeInquiryStaff(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('requires contact_request consent for public inquiries and stores separate consent purposes', function (): void {
    Event::fake([InquiryReceived::class]);

    $agent = makeInquiryStaff(UserRole::Agent);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '135.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة متميزة بحي الزهور',
        ),
        $agent,
    );

    expect(fn () => app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'عمرو سامي',
            customerPhone: '01022223333',
            inquiryType: InquiryType::CallbackRequest,
            propertyId: $property->id,
            contactConsentGranted: false,
        ),
    ))->toThrow(InvalidArgumentException::class);

    $inquiry = app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'عمرو سامي',
            customerPhone: '01022223333',
            inquiryType: InquiryType::ViewingRequest,
            propertyId: $property->id,
            preferredDate: '2026-12-01',
            message: 'أرغب في معاينة الشقة يوم الثلاثاء.',
            contactConsentGranted: true,
            marketingConsentGranted: false,
            privacyNoticeVersion: 'v2-2026',
            sourceIp: '10.0.0.15',
        ),
    );

    Event::assertDispatched(InquiryReceived::class);

    $consents = ConsentRecord::query()
        ->where('customer_id', $inquiry->customer_id)
        ->get()
        ->keyBy(fn (ConsentRecord $record): string => $record->purpose->value);

    expect($inquiry->status)->toBe(InquiryStatus::New)
        ->and($consents->has(ConsentPurpose::ContactRequest->value))->toBeTrue()
        ->and($consents->get(ConsentPurpose::ContactRequest->value)?->granted)->toBeTrue()
        ->and($consents->get(ConsentPurpose::ContactRequest->value)?->privacy_notice_version)->toBe('v2-2026')
        ->and($consents->get(ConsentPurpose::ContactRequest->value)?->source_ip_hash)->not->toBeNull()
        ->and($consents->has(ConsentPurpose::Marketing->value))->toBeTrue()
        ->and($consents->get(ConsentPurpose::Marketing->value)?->granted)->toBeFalse();
});

it('enforces inquiry status transitions, assignment, and scoped visibility', function (): void {
    Event::fake([InquiryAssigned::class]);

    $manager = makeInquiryStaff(UserRole::Manager);
    $agentA = makeInquiryStaff(UserRole::Agent);
    $agentB = makeInquiryStaff(UserRole::Agent);

    $inquiry = app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'منى طارق',
            customerPhone: '01188889999',
            inquiryType: InquiryType::General,
            message: 'استفسار عن شقق التقسيط.',
        ),
    );

    $assigned = app(UpdateInquiryStatusAction::class)->execute(
        $inquiry,
        new UpdateInquiryStatusData(status: InquiryStatus::Assigned, assignedAgentId: $agentA->id),
        $manager,
    );

    Event::assertDispatched(InquiryAssigned::class);

    expect($assigned->assigned_agent_id)->toBe($agentA->id)
        ->and(Inquiry::query()->visibleTo($agentA)->pluck('id')->all())->toBe([$inquiry->id])
        ->and(Inquiry::query()->visibleTo($agentB)->count())->toBe(0);

    expect(fn () => app(UpdateInquiryStatusAction::class)->execute(
        $assigned,
        new UpdateInquiryStatusData(status: InquiryStatus::Closed),
        $agentA,
    ))->toThrow(InvalidArgumentException::class);

    $closed = app(UpdateInquiryStatusAction::class)->execute(
        $assigned,
        new UpdateInquiryStatusData(status: InquiryStatus::Closed, closedReason: 'تم استيفاء الاستفسار هاتفياً.'),
        $agentA,
    );

    expect($closed->status)->toBe(InquiryStatus::Closed);

    expect(fn () => app(UpdateInquiryStatusAction::class)->execute(
        $closed,
        new UpdateInquiryStatusData(status: InquiryStatus::Contacted),
        $manager,
    ))->toThrow(InvalidArgumentException::class);
});

it('logs customer interactions, promotes new customers, and closes open follow-ups', function (): void {
    Event::fake([FollowUpScheduled::class]);

    $agent = makeInquiryStaff(UserRole::Agent);

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'رامي نبيل', phone: '01299990000'),
        $agent,
    );

    expect($customer->status)->toBe(CustomerStatus::New);

    $interaction = app(LogCustomerInteractionAction::class)->execute(
        new LogCustomerInteractionData(
            customerId: $customer->id,
            channel: InteractionChannel::WhatsApp,
            summary: 'إرسال اختيارات الشقق ومتابعة المعاينة غداً.',
            nextFollowUpAt: CarbonImmutable::now()->addDay(),
        ),
        $agent,
    );

    Event::assertDispatched(FollowUpScheduled::class);

    expect($customer->refresh()->status)->toBe(CustomerStatus::Contacted)
        ->and(CustomerInteraction::query()->openFollowUps()->pluck('id')->all())->toContain($interaction->id);

    $completed = app(CompleteFollowUpAction::class)->execute($interaction, $agent);

    expect($completed->follow_up_completed_at)->not->toBeNull()
        ->and(CustomerInteraction::query()->openFollowUps()->pluck('id')->all())->not->toContain($interaction->id);
});
