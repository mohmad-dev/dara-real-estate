<?php

use App\Domains\Customers\Actions\CreateInquiryAction;
use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\CreateInquiryData;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Notifications\Notifications\InquiryReceivedNotification;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Actions\ReviewPropertyAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Data\ReviewPropertyData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Actions\SuspendUserAction;
use App\Domains\Users\Data\SuspendUserData;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Viewings\Actions\ScheduleViewingAction;
use App\Domains\Viewings\Data\ScheduleViewingData;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\RateLimiter;
use Spatie\Activitylog\Models\Activity;

function makeStaffApiUser(UserRole $role, string $email): User
{
    $user = User::factory()->create(['email' => $email]);
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
    RateLimiter::clear('public_form:api_login:'.sha1('127.0.0.1'));
});

it('authenticates staff via Sanctum, handles logout, and immediately revokes tokens upon suspension', function (): void {
    $admin = makeStaffApiUser(UserRole::Admin, 'admin@brokerage.test');
    $agent = makeStaffApiUser(UserRole::Agent, 'agent1@brokerage.test');

    // Invalid password -> 422
    $this->postJson('/api/v1/auth/login', [
        'email' => 'agent1@brokerage.test',
        'password' => 'wrong-password',
    ])->assertStatus(422);

    // Valid login -> 200 with Bearer token and permissions
    $login = $this->postJson('/api/v1/auth/login', [
        'email' => 'AGENT1@BROKERAGE.TEST',
        'password' => 'password',
        'device_name' => 'pixel-8',
    ])
        ->assertOk()
        ->assertJsonStructure([
            'token',
            'token_type',
            'user' => ['id', 'name', 'email', 'status', 'roles', 'permissions', 'unread_notifications_count'],
        ])
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.email', 'agent1@brokerage.test');

    $token = (string) $login->json('token');

    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'agent1@brokerage.test');

    // Logout revokes current access token
    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertOk();

    expect($agent->fresh()?->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->withToken($token)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    // New token issued, then user suspended -> tokens revoked immediately + login rejected 403
    $secondLogin = $this->postJson('/api/v1/auth/login', [
        'email' => 'agent1@brokerage.test',
        'password' => 'password',
    ])->assertOk();
    $secondToken = (string) $secondLogin->json('token');
    expect($agent->fresh()?->tokens()->count())->toBe(1);

    app(SuspendUserAction::class)->execute($agent, new SuspendUserData('مخالفة سياسة العمل'), $admin);
    expect($agent->fresh()?->tokens()->count())->toBe(0);

    $this->app['auth']->forgetGuards();
    $this->withToken($secondToken)
        ->getJson('/api/v1/auth/me')
        ->assertUnauthorized();

    $this->postJson('/api/v1/auth/login', [
        'email' => 'agent1@brokerage.test',
        'password' => 'password',
    ])->assertStatus(403);
});

it('enforces server-side visibleTo scoping, masked phones, audited rate-limited reveal, and agent CRM/viewing mutations', function (): void {
    $manager = makeStaffApiUser(UserRole::Manager, 'manager@brokerage.test');
    $agentA = makeStaffApiUser(UserRole::Agent, 'agentA@brokerage.test');
    $agentB = makeStaffApiUser(UserRole::Agent, 'agentB@brokerage.test');

    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '160.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة المعاينة للعميل أ',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listing = app(SaveListingAction::class)->execute($property, new SaveListingData(OfferType::Sale, '2000000.00'), $manager);
    app(TransitionListingStatusAction::class)->execute($listing, new TransitionListingStatusData(PublicationStatus::Published, $listing->version), $manager);

    $custA = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'عميل أ', phone: '01011112222', assignedAgentId: $agentA->id),
        $manager,
    );
    $custB = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'عميل ب', phone: '01033334444', assignedAgentId: $agentB->id),
        $manager,
    );
    $custUnassigned = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'عميل غير معين', phone: '01055556666', assignedAgentId: null),
        $manager,
    );

    $inqA = app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'عميل أ',
            customerPhone: '01011112222',
            inquiryType: InquiryType::CallbackRequest,
            propertyId: $property->id,
            listingId: $listing->id,
            source: CustomerSource::WebsiteCallback,
        ),
        $manager,
    );
    $inqA->forceFill(['assigned_agent_id' => $agentA->id])->save();

    $inqB = app(CreateInquiryAction::class)->execute(
        new CreateInquiryData(
            customerName: 'عميل ب',
            customerPhone: '01033334444',
            inquiryType: InquiryType::CallbackRequest,
            source: CustomerSource::WebsiteCallback,
        ),
        $manager,
    );
    $inqB->forceFill(['assigned_agent_id' => $agentB->id])->save();

    $viewingB = app(ScheduleViewingAction::class)->execute(
        new ScheduleViewingData(
            propertyId: $property->id,
            customerId: $custB->id,
            scheduledAt: CarbonImmutable::now()->addDays(2),
            listingId: $listing->id,
            agentId: $agentB->id,
        ),
        $manager,
    );

    $agentAToken = (string) $this->postJson('/api/v1/auth/login', [
        'email' => 'agentA@brokerage.test',
        'password' => 'password',
    ])->assertOk()->json('token');

    // Customers scoping & zero raw phone leakage
    $custList = $this->withToken($agentAToken)
        ->getJson('/api/v1/staff/customers')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $custA->id);

    expect((string) $custList->getContent())
        ->not->toContain('01011112222')
        ->not->toContain('11112222')
        ->not->toContain('عميل ب')
        ->not->toContain('عميل غير معين');

    $this->withToken($agentAToken)->getJson("/api/v1/staff/customers/{$custB->id}")->assertForbidden();
    $this->withToken($agentAToken)->getJson("/api/v1/staff/customers/{$custUnassigned->id}")->assertForbidden();

    // Agent cannot reveal phone (lacks customers.reveal_phone permission)
    $this->withToken($agentAToken)
        ->postJson("/api/v1/staff/customers/{$custA->id}/reveal-phone", ['reason' => 'تجربة كشف'])
        ->assertForbidden();

    // Agent logs interaction -> updates status from new to contacted
    $this->withToken($agentAToken)
        ->postJson("/api/v1/staff/customers/{$custA->id}/interactions", [
            'channel' => InteractionChannel::Call->value,
            'summary' => 'تم التواصل وشرح تفاصيل الوحدة.',
            'next_follow_up_at' => CarbonImmutable::now()->addDay()->toIso8601String(),
        ])
        ->assertCreated();
    expect($custA->fresh()?->status)->toBe(CustomerStatus::Contacted);

    // Inquiries scoping & status update
    $this->withToken($agentAToken)
        ->getJson('/api/v1/staff/inquiries')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $inqA->id);

    $this->withToken($agentAToken)
        ->patchJson("/api/v1/staff/inquiries/{$inqB->id}/status", [
            'status' => InquiryStatus::Contacted->value,
        ])
        ->assertForbidden();

    $this->withToken($agentAToken)
        ->patchJson("/api/v1/staff/inquiries/{$inqA->id}/status", [
            'status' => InquiryStatus::Contacted->value,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', InquiryStatus::Contacted->value);

    // Schedule, list, reschedule & complete viewing for own customer
    $viewingResp = $this->withToken($agentAToken)
        ->postJson('/api/v1/staff/viewings', [
            'property_id' => $property->id,
            'customer_id' => $custA->id,
            'listing_id' => $listing->id,
            'inquiry_id' => $inqA->id,
            'scheduled_at' => CarbonImmutable::now()->addDay()->toIso8601String(),
            'agent_notes' => 'معاينة ميدانية',
        ])
        ->assertCreated();

    $viewingAId = (int) $viewingResp->json('data.id');

    $this->withToken($agentAToken)
        ->getJson('/api/v1/staff/viewings?upcoming=1')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $viewingAId);

    $this->withToken($agentAToken)
        ->patchJson("/api/v1/staff/viewings/{$viewingB->id}/status", [
            'status' => ViewingStatus::Confirmed->value,
        ])
        ->assertForbidden();

    $this->withToken($agentAToken)
        ->patchJson("/api/v1/staff/viewings/{$viewingAId}/reschedule", [
            'scheduled_at' => CarbonImmutable::now()->addDays(3)->toIso8601String(),
            'agent_notes' => 'تم تقديم الموعد',
        ])
        ->assertOk();

    $this->withToken($agentAToken)
        ->patchJson("/api/v1/staff/viewings/{$viewingAId}/status", [
            'status' => ViewingStatus::Confirmed->value,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', ViewingStatus::Confirmed->value);

    // Agent cannot schedule viewing for another agent's customer
    $this->withToken($agentAToken)
        ->postJson('/api/v1/staff/viewings', [
            'property_id' => $property->id,
            'customer_id' => $custB->id,
            'scheduled_at' => CarbonImmutable::now()->addDays(4)->toIso8601String(),
        ])
        ->assertForbidden();

    // Manager reveals phone with audit log (zero phone digits in activity_log) & rate limiting
    RateLimiter::clear('customer-phone-reveal:'.$manager->getKey());
    $managerToken = (string) $this->postJson('/api/v1/auth/login', [
        'email' => 'manager@brokerage.test',
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->app['auth']->forgetGuards();

    $this->withToken($managerToken)
        ->postJson("/api/v1/staff/customers/{$custA->id}/reveal-phone", [
            'reason' => 'تأكيد موعد المعاينة',
        ])
        ->assertOk()
        ->assertJsonPath('data.phone', '+201011112222');

    /** @var Activity $revealAudit */
    $revealAudit = Activity::query()
        ->where('event', 'phone_revealed')
        ->where('subject_id', $custA->id)
        ->latest('id')
        ->firstOrFail();

    expect(json_encode($revealAudit->properties->toArray(), JSON_UNESCAPED_UNICODE))
        ->not->toContain('11112222');

    $revealLimit = max(1, (int) config('brokerage.phone_reveal_rate_limit_per_minute', 10));
    for ($i = 1; $i < $revealLimit; $i++) {
        $this->withToken($managerToken)
            ->postJson("/api/v1/staff/customers/{$custA->id}/reveal-phone", ['reason' => 'مراجعة '.$i])
            ->assertOk();
    }

    $this->withToken($managerToken)
        ->postJson("/api/v1/staff/customers/{$custA->id}/reveal-phone", ['reason' => 'تجاوز الحد'])
        ->assertStatus(429);
});

it('lists own database notifications and marks them read via MarkNotificationReadAction', function (): void {
    $agentA = makeStaffApiUser(UserRole::Agent, 'notifA@brokerage.test');
    $agentB = makeStaffApiUser(UserRole::Agent, 'notifB@brokerage.test');

    $agentA->notifyNow(new InquiryReceivedNotification(101, 'طلب معاينة', 'عميل الإشعار أ', 'BS-000001'));
    $agentB->notifyNow(new InquiryReceivedNotification(102, 'طلب معاينة', 'عميل الإشعار ب', 'BS-000002'));

    /** @var DatabaseNotification $notifA */
    $notifA = $agentA->notifications()->firstOrFail();
    /** @var DatabaseNotification $notifB */
    $notifB = $agentB->notifications()->firstOrFail();

    $tokenA = (string) $this->postJson('/api/v1/auth/login', [
        'email' => 'notifA@brokerage.test',
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($tokenA)
        ->getJson('/api/v1/staff/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', (string) $notifA->id)
        ->assertJsonPath('data.0.read_at', null);

    $this->withToken($tokenA)
        ->postJson("/api/v1/staff/notifications/{$notifB->id}/read")
        ->assertNotFound();

    $readResp = $this->withToken($tokenA)
        ->postJson("/api/v1/staff/notifications/{$notifA->id}/read")
        ->assertOk();

    expect($readResp->json('data.read_at'))->not->toBeNull();
    expect($notifA->fresh()?->read_at)->not->toBeNull();
});
