<?php

use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Notifications\Notifications\BuyerListingMatchNotification;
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
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('notifies assigned agents on matching listing publication and price drop only, and scopes /api/v1/staff/matches', function (): void {
    Notification::fake();

    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $agentA = User::factory()->create(['email' => 'match-agent-a@brokerage.test']);
    $agentA->assignRole(UserRole::Agent->value);

    $agentB = User::factory()->create(['email' => 'match-agent-b@brokerage.test']);
    $agentB->assignRole(UserRole::Agent->value);

    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $matchingCustomer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(
            name: 'عميل مطابق',
            phone: '01012341234',
            budgetMin: '1500000.00',
            budgetMax: '2000000.00',
            preferredLocationIds: [$zohour->id],
            desiredCategories: [PropertyCategory::Apartment->value],
            assignedAgentId: $agentA->id,
        ),
        $manager,
    );

    // Archived customer assigned to agentB -> must NEVER match
    app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(
            name: 'عميل مؤرشف',
            phone: '01055551111',
            status: CustomerStatus::Archived,
            budgetMin: '1500000.00',
            budgetMax: '2000000.00',
            preferredLocationIds: [$zohour->id],
            desiredCategories: [PropertyCategory::Apartment->value],
            assignedAgentId: $agentB->id,
        ),
        $manager,
    );

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة مطابقة بالزهور',
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);

    // Initially priced above budget (2.2M) -> publishing does not notify matchingCustomer
    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(OfferType::Sale, '2200000.00'),
        $manager,
    );
    $listing = app(TransitionListingStatusAction::class)->execute(
        $listing,
        new TransitionListingStatusData(PublicationStatus::Published, $listing->version),
        $manager,
    );

    Notification::assertNotSentTo($agentA, BuyerListingMatchNotification::class);

    // Price increase (2.3M) -> still no match
    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(OfferType::Sale, '2300000.00', expectedVersion: $listing->version),
        $manager,
        $listing,
    );
    Notification::assertNotSentTo($agentA, BuyerListingMatchNotification::class);

    // Price drop into budget (1.9M) -> notifies agentA with zero phone digits
    $listing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(OfferType::Sale, '1900000.00', expectedVersion: $listing->version),
        $manager,
        $listing,
    );

    Notification::assertSentTo(
        $agentA,
        BuyerListingMatchNotification::class,
        static function (BuyerListingMatchNotification $notification) use ($matchingCustomer, $property, $agentA): bool {
            $db = $notification->toDatabase($agentA);
            $encoded = (string) json_encode($db, JSON_UNESCAPED_UNICODE);

            return $notification->customerId === $matchingCustomer->id
                && $notification->propertyCode === $property->code
                && $notification->score === 100
                && $notification->triggerReason === 'price_drop'
                && ! str_contains($encoded, '12341234');
        },
    );
    Notification::assertNotSentTo($agentB, BuyerListingMatchNotification::class);

    // API /api/v1/staff/matches: agentA sees match, agentB sees 0
    $tokenA = (string) $this->postJson('/api/v1/auth/login', [
        'email' => 'match-agent-a@brokerage.test',
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($tokenA)
        ->getJson('/api/v1/staff/matches')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.score', 100)
        ->assertJsonPath('data.0.customer.id', $matchingCustomer->id)
        ->assertJsonPath('data.0.listing.property.code', $property->code);

    $this->app['auth']->forgetGuards();
    $tokenB = (string) $this->postJson('/api/v1/auth/login', [
        'email' => 'match-agent-b@brokerage.test',
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($tokenB)
        ->getJson('/api/v1/staff/matches')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});
