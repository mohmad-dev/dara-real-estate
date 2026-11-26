<?php

use App\Domains\Users\Actions\CreateUserAction;
use App\Domains\Users\Actions\ReactivateUserAction;
use App\Domains\Users\Actions\SuspendUserAction;
use App\Domains\Users\Actions\UpdateUserAction;
use App\Domains\Users\Data\CreateUserData;
use App\Domains\Users\Data\SuspendUserData;
use App\Domains\Users\Data\UpdateUserData;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use App\Domains\Users\Events\UserSuspended;
use App\Models\User;
use App\Support\PhoneCipher;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function makeUser(UserRole $role, array $attributes = []): User
{
    $user = User::factory()->create($attributes);
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
});

it('seeds roles and permissions idempotently', function (): void {
    $this->seed(RoleAndPermissionSeeder::class);

    expect(Role::count())->toBe(4)
        ->and(Permission::count())->toBe(count(PermissionName::cases()))
        ->and(Role::findByName('admin')->permissions)->toHaveCount(count(PermissionName::cases()))
        ->and(Role::findByName('agent')->hasPermissionTo(PermissionName::CustomersRevealPhone->value))->toBeFalse()
        ->and(Role::findByName('manager')->hasPermissionTo(PermissionName::CustomersRevealPhone->value))->toBeTrue()
        ->and(Role::findByName('finance')->hasPermissionTo(PermissionName::FinanceManage->value))->toBeTrue()
        ->and(Role::findByName('manager')->hasPermissionTo(PermissionName::UsersCreate->value))->toBeFalse();
});

it('creates a user with role, encrypted phone and hash without logging phone digits', function (): void {
    $admin = makeUser(UserRole::Admin);

    $user = app(CreateUserAction::class)->execute(
        new CreateUserData('Sara Agent', 'sara@example.com', 'a-strong-password', UserRole::Agent, '010 1234 5678'),
        $admin,
    );

    $raw = DB::table('users')->where('id', $user->id)->first();

    expect($user->hasRole('agent'))->toBeTrue()
        ->and($user->status)->toBe(UserStatus::Active)
        ->and($raw->phone_encrypted)->not->toContain('1234')
        ->and($raw->phone_hash)->toBe(PhoneCipher::hash('01012345678'))
        ->and($user->phone_encrypted)->toBe('+201012345678');

    $logs = Activity::query()->get()->toJson();

    expect($logs)->not->toContain('1234')
        ->and($logs)->not->toContain('+2010')
        ->and($logs)->not->toContain($raw->phone_hash)
        ->and($logs)->not->toContain('a-strong-password');
});

it('forbids creating users without the users.create permission', function (): void {
    $manager = makeUser(UserRole::Manager);

    expect(fn () => app(CreateUserAction::class)->execute(
        new CreateUserData('X', 'x@example.com', 'a-strong-password', UserRole::Agent),
        $manager,
    ))->toThrow(AuthorizationException::class);
});

it('updates a user, syncs the role and logs the role change', function (): void {
    $admin = makeUser(UserRole::Admin);
    $agent = makeUser(UserRole::Agent);

    app(UpdateUserAction::class)->execute(
        $agent,
        new UpdateUserData('Renamed', $agent->email, UserRole::Manager, null, '01155551234'),
        $admin,
    );

    $agent->refresh();

    expect($agent->name)->toBe('Renamed')
        ->and($agent->hasRole('manager'))->toBeTrue()
        ->and($agent->hasRole('agent'))->toBeFalse()
        ->and($agent->phone_hash)->toBe(PhoneCipher::hash('01155551234'))
        ->and(Activity::query()->where('event', 'role_changed')->count())->toBe(1);
});

it('suspends a user, kills sessions, blocks panel access and audits without phone data', function (): void {
    Event::fake([UserSuspended::class]);

    $admin = makeUser(UserRole::Admin);
    $agent = makeUser(UserRole::Agent, ['phone_encrypted' => '+201012345678', 'phone_hash' => PhoneCipher::hash('01012345678')]);
    $agent->givePermissionTo(PermissionName::ReportsViewFinancial->value);

    DB::table('sessions')->insert([
        'id' => 'session-1', 'user_id' => $agent->id, 'ip_address' => '127.0.0.1',
        'user_agent' => 'test', 'payload' => 'x', 'last_activity' => time(),
    ]);

    app(SuspendUserAction::class)->execute($agent, new SuspendUserData('Left the company'), $admin);

    $agent->refresh();

    expect($agent->isSuspended())->toBeTrue()
        ->and($agent->suspension_reason)->toBe('Left the company')
        ->and($agent->suspended_at)->not->toBeNull()
        ->and($agent->getDirectPermissions())->toHaveCount(0)
        ->and(DB::table('sessions')->where('user_id', $agent->id)->count())->toBe(0)
        ->and($agent->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();

    Event::assertDispatched(UserSuspended::class, fn (UserSuspended $event): bool => $event->userId === $agent->id
        && $event->suspendedByUserId === $admin->id);

    $audit = Activity::query()->where('event', 'suspended')->first();

    expect($audit)->not->toBeNull()
        ->and($audit->causer_id)->toBe($admin->id)
        ->and($audit->subject_id)->toBe($agent->id)
        ->and(Activity::query()->get()->toJson())->not->toContain('1234');
});

it('rejects self suspension and suspension by users without permission', function (): void {
    $admin = makeUser(UserRole::Admin);
    $manager = makeUser(UserRole::Manager);
    $agent = makeUser(UserRole::Agent);

    expect(fn () => app(SuspendUserAction::class)->execute($admin, new SuspendUserData('x'), $admin))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => app(SuspendUserAction::class)->execute($agent, new SuspendUserData('x'), $manager))
        ->toThrow(AuthorizationException::class);
});

it('reactivates a suspended user', function (): void {
    $admin = makeUser(UserRole::Admin);
    $agent = makeUser(UserRole::Agent);

    app(SuspendUserAction::class)->execute($agent, new SuspendUserData('Review'), $admin);
    app(ReactivateUserAction::class)->execute($agent->refresh(), $admin);

    $agent->refresh();

    expect($agent->isActive())->toBeTrue()
        ->and($agent->suspended_at)->toBeNull()
        ->and($agent->suspension_reason)->toBeNull()
        ->and($agent->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();
});

it('logs a suspended user out on their next request', function (): void {
    $agent = makeUser(UserRole::Agent, [
        'status' => UserStatus::Suspended,
        'suspended_at' => now(),
        'suspension_reason' => 'Policy',
    ]);

    $this->actingAs($agent)
        ->get('/admin')
        ->assertRedirect(route('filament.admin.auth.login'));

    $this->assertGuest();
});

it('lets an active user with a role reach the panel', function (): void {
    $agent = makeUser(UserRole::Agent);

    $this->actingAs($agent)->get('/admin')->assertOk();
});

it('applies user visibility policy and scope per role', function (): void {
    $admin = makeUser(UserRole::Admin);
    $manager = makeUser(UserRole::Manager);
    $finance = makeUser(UserRole::Finance);
    $agent = makeUser(UserRole::Agent);

    expect($admin->can('create', User::class))->toBeTrue()
        ->and($admin->can('suspend', $agent))->toBeTrue()
        ->and($manager->can('viewAny', User::class))->toBeTrue()
        ->and($manager->can('view', $agent))->toBeTrue()
        ->and($manager->can('create', User::class))->toBeFalse()
        ->and($manager->can('suspend', $agent))->toBeFalse()
        ->and($agent->can('viewAny', User::class))->toBeFalse()
        ->and($agent->can('view', $finance))->toBeFalse()
        ->and($agent->can('view', $agent))->toBeTrue()
        ->and($finance->can('update', $agent))->toBeFalse();

    expect(User::query()->visibleTo($admin)->count())->toBe(4)
        ->and(User::query()->visibleTo($manager)->count())->toBe(4)
        ->and(User::query()->visibleTo($agent)->pluck('id')->all())->toBe([$agent->id])
        ->and(User::query()->visibleTo($finance)->pluck('id')->all())->toBe([$finance->id]);
});

it('renders the Arabic RTL login page', function (): void {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});
