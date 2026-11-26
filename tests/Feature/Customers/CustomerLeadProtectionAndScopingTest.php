<?php

use App\Domains\Customers\Actions\AssignCustomerAction;
use App\Domains\Customers\Actions\ExportCustomersAction;
use App\Domains\Customers\Actions\RevealCustomerPhoneAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\AssignCustomerData;
use App\Domains\Customers\Data\ExportCustomersData;
use App\Domains\Customers\Data\RevealCustomerPhoneData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Events\CustomerCreated;
use App\Domains\Customers\Events\DuplicateLeadDetected;
use App\Domains\Customers\Exceptions\LeadOwnershipConflictException;
use App\Domains\Customers\Exceptions\PhoneRevealRateLimitExceededException;
use App\Domains\Customers\Models\Customer;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Models\Activity;

function makeCrmActor(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('scopes customer visibility strictly per role and isolates unassigned leads from agents', function (): void {
    $agentA = makeCrmActor(UserRole::Agent);
    $agentB = makeCrmActor(UserRole::Agent);
    $manager = makeCrmActor(UserRole::Manager);
    $finance = makeCrmActor(UserRole::Finance);

    $customerA = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'سعيد علي', phone: '01011112222'),
        $agentA,
    );

    $customerB = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'مروان عادل', phone: '01133334444'),
        $agentB,
    );

    expect($customerA->assigned_agent_id)->toBe($agentA->id)
        ->and(Customer::query()->visibleTo($agentA)->pluck('id')->all())->toBe([$customerA->id])
        ->and(Customer::query()->visibleTo($agentB)->pluck('id')->all())->toBe([$customerB->id])
        ->and(Customer::query()->visibleTo($manager)->count())->toBe(2)
        ->and(Customer::query()->visibleTo($finance)->count())->toBe(0)
        ->and($agentA->can('view', $customerA))->toBeTrue()
        ->and($agentA->can('view', $customerB))->toBeFalse()
        ->and($agentA->can('update', $customerB))->toBeFalse()
        ->and($finance->can('viewAny', Customer::class))->toBeFalse();
});

it('protects lead ownership on duplicate phone_hash without leaking PII to other agents', function (): void {
    Event::fake([CustomerCreated::class, DuplicateLeadDetected::class]);

    $agentA = makeCrmActor(UserRole::Agent);
    $agentB = makeCrmActor(UserRole::Agent);
    $manager = makeCrmActor(UserRole::Manager);

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'هشام فتحي', phone: '01244445555', source: CustomerSource::WalkIn),
        $agentA,
    );

    Event::assertDispatched(CustomerCreated::class);

    // Another agent submits same phone using Arabic-Indic + international format -> conflict without leaking Agent A's lead details
    expect(fn () => app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'محاولة تسجيل', phone: '+20 ١٢٤٤٤٤٥٥٥٥'),
        $agentB,
    ))->toThrow(LeadOwnershipConflictException::class);

    Event::assertDispatched(DuplicateLeadDetected::class, fn (DuplicateLeadDetected $event): bool => $event->existingCustomerId === $customer->id
        && $event->existingAgentId === $agentA->id
        && $event->attemptedByUserId === $agentB->id);

    // Public inquiry merge keeps Agent A's ownership intact
    $merged = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'هشام فتحي', phone: '01244445555', requirementsNotes: 'طلب معاينة إضافي'),
        null,
    );

    expect($merged->id)->toBe($customer->id)
        ->and($merged->assigned_agent_id)->toBe($agentA->id)
        ->and($merged->requirements_notes)->toContain('طلب معاينة إضافي');

    // Only manager/admin can reassign
    expect(fn () => app(AssignCustomerAction::class)->execute(
        $customer,
        new AssignCustomerData($agentB->id),
        $agentB,
    ))->toThrow(AuthorizationException::class);

    $reassigned = app(AssignCustomerAction::class)->execute(
        $customer,
        new AssignCustomerData($agentB->id),
        $manager,
    );

    expect($reassigned->assigned_agent_id)->toBe($agentB->id);
});

it('gates, rate-limits, and audits phone reveals without logging raw or partial digits', function (): void {
    config()->set('brokerage.phone_reveal_rate_limit_per_minute', 2);

    $agent = makeCrmActor(UserRole::Agent);
    $manager = makeCrmActor(UserRole::Manager);
    RateLimiter::clear('customer-phone-reveal:'.$manager->id);

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'ياسر نبيل', phone: '01577778888'),
        $agent,
    );

    expect(fn () => app(RevealCustomerPhoneAction::class)->execute(
        $customer,
        new RevealCustomerPhoneData('متابعة عميل'),
        $agent,
    ))->toThrow(AuthorizationException::class);

    $phone = app(RevealCustomerPhoneAction::class)->execute(
        $customer,
        new RevealCustomerPhoneData('مراجعة ليد وتأكيد الموعد', '192.168.1.25'),
        $manager,
    );

    expect($phone)->toBe('+201577778888')
        ->and($customer->maskedPhone())->toContain('•••••')
        ->and($customer->toArray())->not->toHaveKey('phone_encrypted')
        ->and($customer->toArray())->not->toHaveKey('phone_hash');

    $revealLog = Activity::query()
        ->where('subject_id', $customer->id)
        ->where('subject_type', Customer::class)
        ->where('event', 'phone_revealed')
        ->latest('id')
        ->firstOrFail();

    $encodedLog = (string) json_encode($revealLog->properties?->toArray(), JSON_UNESCAPED_UNICODE);
    expect($encodedLog)
        ->not->toContain('1577778888')
        ->not->toContain('8888')
        ->toContain('مراجعة ليد');

    app(RevealCustomerPhoneAction::class)->execute(
        $customer,
        new RevealCustomerPhoneData('اتصال إشرافي ثانٍ'),
        $manager,
    );

    expect(fn () => app(RevealCustomerPhoneAction::class)->execute(
        $customer,
        new RevealCustomerPhoneData('تجاوز الحد'),
        $manager,
    ))->toThrow(PhoneRevealRateLimitExceededException::class);
});

it('gates and audits customer exports while masking phones by default', function (): void {
    $agent = makeCrmActor(UserRole::Agent);
    $manager = makeCrmActor(UserRole::Manager);

    app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'ليلى حسن', phone: '01066667777'),
        $agent,
    );

    expect(fn () => app(ExportCustomersAction::class)->execute(
        new ExportCustomersData('تصدير غير مصرح'),
        $agent,
    ))->toThrow(AuthorizationException::class);

    $maskedRows = app(ExportCustomersAction::class)->execute(
        new ExportCustomersData('تقرير المتابعة الشهري', includeUnmaskedPhones: false),
        $manager,
    );

    expect($maskedRows)->toHaveCount(1)
        ->and($maskedRows[0]['phone'])->toContain('•••••')
        ->and($maskedRows[0]['phone'])->not->toBe('+201066667777');

    $exportLog = Activity::query()
        ->where('event', 'customers_exported')
        ->latest('id')
        ->firstOrFail();

    expect((string) json_encode($exportLog->properties?->toArray(), JSON_UNESCAPED_UNICODE))
        ->toContain('تقرير المتابعة الشهري')
        ->not->toContain('1066667777');
});
