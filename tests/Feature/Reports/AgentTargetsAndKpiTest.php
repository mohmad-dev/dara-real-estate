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
use App\Domains\Reports\Actions\UpsertAgentTargetAction;
use App\Domains\Reports\Data\UpsertAgentTargetData;
use App\Domains\Reports\Models\AgentTarget;
use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('manages agent monthly targets with role authorization and computes achievement percentages', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $agent = User::factory()->create(['name' => 'وكيل الأهداف']);
    $agent->assignRole(UserRole::Agent->value);

    $otherAgent = User::factory()->create();
    $otherAgent->assignRole(UserRole::Agent->value);

    $month = CarbonImmutable::now()->startOfMonth();

    // Agent cannot upsert targets
    expect(fn () => app(UpsertAgentTargetAction::class)->execute(
        new UpsertAgentTargetData($agent->id, $month, 10, 2, '2000000.00'),
        $agent,
    ))->toThrow(AuthorizationException::class);

    // Manager sets target for agent
    $target = app(UpsertAgentTargetAction::class)->execute(
        new UpsertAgentTargetData($agent->id, $month, 12, 2, '4000000.00', 'هدف الربع الأول'),
        $manager,
    );

    expect($target->target_deals)->toBe(2);
    expect($target->target_sales_volume)->toBe('4000000.00');

    // Scope visibility check
    expect(AgentTarget::query()->visibleTo($otherAgent)->count())->toBe(0);
    expect(AgentTarget::query()->visibleTo($agent)->count())->toBe(1);

    // Complete 1 deal worth 2,000,000.00 for agent -> 50.0% deals and 50.0% volume achievement
    $zohour = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::StaffAgent,
            locationId: $zohour->id,
            category: PropertyCategory::Apartment,
            areaSqm: '150.00',
            finishingStatus: FinishingStatus::SuperLux,
            titleAr: 'شقة صفقة الهدف',
            assignedAgentId: $agent->id,
        ),
        $manager,
    );
    app(ReviewPropertyAction::class)->execute($property, new ReviewPropertyData(ReviewStatus::Approved), $manager);
    $listing = app(SaveListingAction::class)->execute($property, new SaveListingData(OfferType::Sale, '2000000.00'), $manager);

    $customer = app(UpsertCustomerAction::class)->execute(
        new UpsertCustomerData(name: 'عميل الصفقة', phone: '01077889900', assignedAgentId: $agent->id),
        $manager,
    );

    $deal = app(CreateDealAction::class)->execute(
        new CreateDealData(
            propertyId: $property->id,
            listingId: $listing->id,
            customerId: $customer->id,
            assignedAgentId: $agent->id,
            paymentMode: PaymentMode::Cash,
        ),
        $manager,
    );

    $deal = app(TransitionDealStatusAction::class)->execute(
        $deal,
        new TransitionDealStatusData(DealStatus::Negotiating, $deal->version),
        $manager,
    );
    $deal = app(TransitionDealStatusAction::class)->execute(
        $deal,
        new TransitionDealStatusData(DealStatus::Agreed, $deal->version, agreedPrice: '2000000.00'),
        $manager,
    );

    app(CompleteDealAction::class)->execute(
        $deal,
        new CompleteDealData(
            expectedVersion: $deal->version,
            agreedPrice: '2000000.00',
        ),
        $manager,
    );

    $agentRows = app(AgentPerformanceQuery::class)->execute($agent);
    expect($agentRows)->toHaveCount(1);
    expect($agentRows[0]->dealsCompleted)->toBe(1);
    expect($agentRows[0]->targetDeals)->toBe(2);
    expect($agentRows[0]->dealsAchievementPercent)->toBe('50.0');
    expect($agentRows[0]->targetSalesVolume)->toBe('4000000.00');
    expect($agentRows[0]->volumeAchievementPercent)->toBe('50.0');
});
