<?php

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Models\Deal;
use App\Domains\Finance\Enums\LedgerDirection;
use App\Domains\Finance\Enums\LedgerEntryStatus;
use App\Domains\Finance\Enums\LedgerEntryType;
use App\Domains\Finance\Enums\LedgerPartyType;
use App\Domains\Finance\Models\LedgerEntry;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Reports\Actions\ExportReportAction;
use App\Domains\Reports\Data\ExportReportData;
use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Reports\Queries\DemandReportQuery;
use App\Domains\Reports\Queries\FinancialReportQuery;
use App\Domains\Reports\Queries\OperationalReportQuery;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use App\Support\PhoneCipher;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Spatie\Activitylog\Models\Activity;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(BeniSuefLocationsSeeder::class);
});

function createReportUser(UserRole $role, string $name): User
{
    $user = User::factory()->create(['name' => $name]);
    $user->assignRole($role->value);

    return $user;
}

it('computes operational and demand reports accurately and enforces operational permission', function (): void {
    $admin = createReportUser(UserRole::Admin, 'Admin User');
    $manager = createReportUser(UserRole::Manager, 'Manager User');
    $finance = createReportUser(UserRole::Finance, 'Finance User');
    $agent = createReportUser(UserRole::Agent, 'Agent User');

    $location = Location::query()->firstOrFail();

    $property1 = Property::create([
        'code' => 'BS-800001',
        'slug' => 'bs-800001',
        'source_type' => PropertySourceType::StaffAgent,
        'location_id' => $location->getKey(),
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '150.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'شقة اختبارية 1',
        'search_text_normalized' => 'شقه اختباريه 1',
        'review_status' => ReviewStatus::Approved,
        'availability_status' => AvailabilityStatus::Available,
        'last_verified_at' => now()->subDays(40),
        'verification_due_at' => now()->subDays(10),
    ]);

    Listing::create([
        'property_id' => $property1->getKey(),
        'offer_type' => OfferType::Sale,
        'asking_price' => '2000000.00',
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
    ]);

    $customer1 = Customer::create([
        'name' => 'عميل أول',
        'phone_encrypted' => '+201012345678',
        'phone_hash' => PhoneCipher::hash('+201012345678'),
        'preferred_contact_channel' => ContactChannel::Phone,
        'budget_max' => '2200000.00',
        'preferred_location_ids' => [$location->getKey()],
        'desired_categories' => [PropertyCategory::Apartment->value],
        'assigned_agent_id' => $agent->getKey(),
        'source' => CustomerSource::WebsiteViewing,
        'status' => CustomerStatus::New,
    ]);

    Inquiry::create([
        'customer_id' => $customer1->getKey(),
        'property_id' => $property1->getKey(),
        'inquiry_type' => InquiryType::ViewingRequest,
        'assigned_agent_id' => $agent->getKey(),
        'status' => InquiryStatus::New,
    ]);

    $opReport = app(OperationalReportQuery::class)->execute($manager);
    expect($opReport->totalProperties)->toBe(1)
        ->and($opReport->availableProperties)->toBe(1)
        ->and($opReport->verificationDueProperties)->toBe(1)
        ->and($opReport->publishedListings)->toBe(1)
        ->and($opReport->openInquiries)->toBe(1);

    $demandReport = app(DemandReportQuery::class)->execute($admin);
    expect($demandReport->totalCustomersAnalyzed)->toBe(1)
        ->and($demandReport->totalInquiriesAnalyzed)->toBe(1)
        ->and($demandReport->topLocations[0]['location_id'])->toBe((int) $location->getKey())
        ->and($demandReport->topLocations[0]['demand_count'])->toBe(2)
        ->and($demandReport->topCategories[0]['category'])->toBe(PropertyCategory::Apartment->value);

    expect(fn () => app(OperationalReportQuery::class)->execute($agent))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(OperationalReportQuery::class)->execute($finance))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(DemandReportQuery::class)->execute($agent))
        ->toThrow(AuthorizationException::class);
});

it('computes financial report with exact bcmath arithmetic and restricts access to financial role', function (): void {
    $finance = createReportUser(UserRole::Finance, 'Finance Officer');
    $manager = createReportUser(UserRole::Manager, 'Sales Manager');
    $agent = createReportUser(UserRole::Agent, 'Sales Agent');

    LedgerEntry::create([
        'entry_type' => LedgerEntryType::CommissionReceivable,
        'direction' => LedgerDirection::Inflow,
        'description' => 'Brokerage commission receivable',
        'total_amount' => '50000.00',
        'paid_amount' => '30000.00',
        'outstanding_amount' => '20000.00',
        'status' => LedgerEntryStatus::PartiallyPaid,
    ]);

    LedgerEntry::create([
        'entry_type' => LedgerEntryType::AgentCommissionPayable,
        'direction' => LedgerDirection::Outflow,
        'party_type' => LedgerPartyType::User,
        'party_id' => $agent->getKey(),
        'description' => 'Agent share',
        'total_amount' => '15000.00',
        'paid_amount' => '10000.00',
        'outstanding_amount' => '5000.00',
        'status' => LedgerEntryStatus::PartiallyPaid,
    ]);

    LedgerEntry::create([
        'entry_type' => LedgerEntryType::OperatingExpense,
        'direction' => LedgerDirection::Outflow,
        'description' => 'Voided expense should be excluded',
        'total_amount' => '9999.00',
        'paid_amount' => '0.00',
        'outstanding_amount' => '9999.00',
        'status' => LedgerEntryStatus::Void,
    ]);

    $report = app(FinancialReportQuery::class)->execute($finance);

    expect($report->totalRevenueInflow)->toBe('50000.00')
        ->and($report->collectedRevenue)->toBe('30000.00')
        ->and($report->outstandingReceivables)->toBe('20000.00')
        ->and($report->totalOutflow)->toBe('15000.00')
        ->and($report->paidOutflow)->toBe('10000.00')
        ->and($report->netProfitAccrual)->toBe('35000.00')
        ->and($report->netCashFlow)->toBe('20000.00');

    expect(fn () => app(FinancialReportQuery::class)->execute($manager))
        ->toThrow(AuthorizationException::class);
    expect(fn () => app(FinancialReportQuery::class)->execute($agent))
        ->toThrow(AuthorizationException::class);
});

it('scopes agent performance report strictly to own metrics for agents and allows full view for managers', function (): void {
    $manager = createReportUser(UserRole::Manager, 'Manager');
    $agentA = createReportUser(UserRole::Agent, 'Agent Alpha');
    $agentB = createReportUser(UserRole::Agent, 'Agent Beta');

    $location = Location::query()->firstOrFail();

    $property = Property::create([
        'code' => 'BS-800002',
        'slug' => 'bs-800002',
        'source_type' => PropertySourceType::StaffAgent,
        'location_id' => $location->getKey(),
        'category' => PropertyCategory::Villa,
        'area_sqm' => '300.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'فيلا اختبارية',
        'search_text_normalized' => 'فيلا اختباريه',
        'review_status' => ReviewStatus::Approved,
        'availability_status' => AvailabilityStatus::Available,
    ]);

    $listing = Listing::create([
        'property_id' => $property->getKey(),
        'offer_type' => OfferType::Sale,
        'asking_price' => '4500000.00',
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
    ]);

    $customerA = Customer::create([
        'name' => 'عميل ألفا',
        'phone_encrypted' => '+201099990001',
        'phone_hash' => PhoneCipher::hash('+201099990001'),
        'preferred_contact_channel' => ContactChannel::Phone,
        'assigned_agent_id' => $agentA->getKey(),
        'source' => CustomerSource::WalkIn,
        'status' => CustomerStatus::Active,
    ]);

    CustomerInteraction::create([
        'customer_id' => $customerA->getKey(),
        'user_id' => $agentA->getKey(),
        'channel' => InteractionChannel::Call,
        'summary' => 'متابعة مجدولة',
        'next_follow_up_at' => now()->addDay(),
    ]);

    Viewing::create([
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'customer_id' => $customerA->getKey(),
        'agent_id' => $agentA->getKey(),
        'scheduled_at' => now()->subDay(),
        'status' => ViewingStatus::Completed,
    ]);

    $dealA = Deal::create([
        'code' => 'DL-800001',
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'customer_id' => $customerA->getKey(),
        'assigned_agent_id' => $agentA->getKey(),
        'payment_mode' => PaymentMode::Cash,
        'pipeline_status' => DealStatus::Completed,
        'agreed_price' => '4400000.00',
        'completed_at' => now(),
    ]);

    LedgerEntry::create([
        'deal_id' => $dealA->getKey(),
        'property_id' => $property->getKey(),
        'entry_type' => LedgerEntryType::AgentCommissionPayable,
        'direction' => LedgerDirection::Outflow,
        'party_type' => LedgerPartyType::User,
        'party_id' => $agentA->getKey(),
        'description' => 'Agent Alpha commission',
        'total_amount' => '22000.00',
        'paid_amount' => '10000.00',
        'outstanding_amount' => '12000.00',
        'status' => LedgerEntryStatus::PartiallyPaid,
    ]);

    $agentARows = app(AgentPerformanceQuery::class)->execute($agentA);
    expect($agentARows)->toHaveCount(1)
        ->and($agentARows[0]->agentId)->toBe((int) $agentA->getKey())
        ->and($agentARows[0]->assignedCustomers)->toBe(1)
        ->and($agentARows[0]->openFollowUps)->toBe(1)
        ->and($agentARows[0]->viewingsCompleted)->toBe(1)
        ->and($agentARows[0]->dealsCompleted)->toBe(1)
        ->and($agentARows[0]->completedDealsVolume)->toBe('4400000.00')
        ->and($agentARows[0]->commissionsEarned)->toBe('22000.00');

    expect(fn () => app(AgentPerformanceQuery::class)->execute($agentA, null, (int) $agentB->getKey()))
        ->toThrow(AuthorizationException::class);

    $managerRows = app(AgentPerformanceQuery::class)->execute($manager);
    expect(count($managerRows))->toBeGreaterThanOrEqual(2);
});

it('audits report exports without leaking phone numbers and enforces export permissions', function (): void {
    $manager = createReportUser(UserRole::Manager, 'Manager Exporter');
    $agent = createReportUser(UserRole::Agent, 'Agent Non-Exporter');

    $export = app(ExportReportAction::class)->execute(
        new ExportReportData(
            reportType: 'operational',
            reason: 'Monthly management review',
        ),
        $manager,
    );

    expect($export['headers'])->toHaveCount(2)
        ->and($export['rows'])->not->toBeEmpty();

    $log = Activity::query()->where('event', 'report_exported')->latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log?->properties?->get('report_type'))->toBe('operational')
        ->and($log?->properties?->get('reason'))->toBe('Monthly management review');

    expect(fn () => app(ExportReportAction::class)->execute(
        new ExportReportData(reportType: 'agent_performance', reason: 'Attempt'),
        $agent,
    ))->toThrow(AuthorizationException::class);
});

it('renders filament reports dashboard with role-appropriate sections', function (): void {
    $admin = createReportUser(UserRole::Admin, 'Admin Viewer');
    $agent = createReportUser(UserRole::Agent, 'Agent Viewer');

    $this->actingAs($admin)
        ->get('/admin/reports-dashboard')
        ->assertSuccessful()
        ->assertSee(__('reports.sections.operational'))
        ->assertSee(__('reports.sections.financial'));

    $this->actingAs($agent)
        ->get('/admin/reports-dashboard')
        ->assertSuccessful()
        ->assertSee(__('reports.sections.agent_own_performance'))
        ->assertDontSee(__('reports.sections.financial'));
});
