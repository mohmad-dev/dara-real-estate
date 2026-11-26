<?php

use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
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
use App\Domains\Users\Enums\UserRole;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Models\Viewing;
use App\Livewire\Owners\OwnerPortalPage;
use App\Models\User;
use App\Support\PhoneCipher;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

function createOwnerWithProperty(string $phone = '01012345678', string $code = 'BS-900001'): array
{
    $location = Location::query()->firstOrFail();

    $normalized = PhoneCipher::normalize($phone);
    $owner = Owner::query()->create([
        'name' => 'أحمد المالك',
        'phone_encrypted' => $normalized,
        'phone_hash' => PhoneCipher::hash($normalized),
        'owner_type' => OwnerType::Individual,
    ]);

    $property = Property::query()->create([
        'code' => $code,
        'slug' => 'owner-prop-'.strtolower($code),
        'source_type' => PropertySourceType::DirectOwner,
        'owner_id' => $owner->id,
        'location_id' => $location->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '150.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'شقة مميزة للمالك',
        'review_status' => ReviewStatus::Approved,
        'availability_status' => AvailabilityStatus::Available,
    ]);

    $listing = Listing::query()->create([
        'property_id' => $property->id,
        'offer_type' => OfferType::Sale,
        'asking_price' => '2500000.00',
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
        'published_at' => now(),
    ]);

    return [$owner, $property, $listing];
}

it('authenticates an owner with phone and property code or tracking code and hides buyer pii', function (): void {
    [$owner, $property, $listing] = createOwnerWithProperty('01012345678', 'BS-900101');

    $ownerRequest = OwnerRequest::query()->create([
        'tracking_code' => 'REQ-2026-PORTAL01',
        'owner_id' => $owner->id,
        'property_id' => $property->id,
        'listing_id' => $listing->id,
        'request_type' => OwnerRequestType::NewSubmission,
        'status' => OwnerRequestStatus::Approved,
        'payload' => ['property_code' => $property->code],
    ]);

    $buyerPhone = PhoneCipher::normalize('01199887766');
    $customer = Customer::query()->create([
        'name' => 'مشتري سري جداً',
        'phone_encrypted' => $buyerPhone,
        'phone_hash' => PhoneCipher::hash($buyerPhone),
        'source' => CustomerSource::cases()[0],
        'status' => CustomerStatus::New,
    ]);

    $agent = User::factory()->create();
    $agent->assignRole(UserRole::Agent->value);

    Viewing::query()->create([
        'property_id' => $property->id,
        'listing_id' => $listing->id,
        'customer_id' => $customer->id,
        'agent_id' => $agent->id,
        'scheduled_at' => now()->addDay(),
        'status' => ViewingStatus::Scheduled,
    ]);

    Inquiry::query()->create([
        'property_id' => $property->id,
        'listing_id' => $listing->id,
        'customer_id' => $customer->id,
        'inquiry_type' => InquiryType::cases()[0],
        'status' => InquiryStatus::New,
    ]);

    // Login using property code
    $loginByProp = $this->postJson('/api/v1/owner/portal/login', [
        'owner_phone' => '01012345678',
        'reference_code' => 'BS-900101',
    ]);

    $loginByProp->assertOk()
        ->assertJsonStructure(['token', 'expires_at', 'owner' => ['id', 'name', 'masked_phone']]);

    $token = (string) $loginByProp->json('token');

    // Login using tracking code also works
    $this->postJson('/api/v1/owner/portal/login', [
        'owner_phone' => '01012345678',
        'reference_code' => $ownerRequest->tracking_code,
    ])->assertOk();

    // Dashboard returns aggregate counts and ZERO buyer PII
    $dashboard = $this->withHeader('X-Owner-Token', $token)
        ->getJson('/api/v1/owner/portal/dashboard');

    $dashboard->assertOk()
        ->assertJsonPath('data.stats.total_properties', 1)
        ->assertJsonPath('data.stats.published_listings', 1)
        ->assertJsonPath('data.stats.total_viewings', 1)
        ->assertJsonPath('data.stats.total_inquiries', 1)
        ->assertJsonPath('data.properties.0.code', 'BS-900101')
        ->assertJsonPath('data.properties.0.viewings_count', 1)
        ->assertJsonPath('data.properties.0.inquiries_count', 1);

    $rawJson = $dashboard->getContent();
    expect($rawJson)->not->toContain('مشتري سري جداً')
        ->and($rawJson)->not->toContain('01199887766')
        ->and($rawJson)->not->toContain('1199887766');
});

it('rejects wrong owner credentials and unauthorized property change requests and revokes tokens on logout', function (): void {
    [$owner, $property] = createOwnerWithProperty('01012345678', 'BS-900201');
    [, $otherProperty] = createOwnerWithProperty('01099998888', 'BS-900202');

    // Wrong reference code returns 422
    $this->postJson('/api/v1/owner/portal/login', [
        'owner_phone' => '01012345678',
        'reference_code' => 'BS-900202',
    ])->assertStatus(422);

    $token = (string) $this->postJson('/api/v1/owner/portal/login', [
        'owner_phone' => '01012345678',
        'reference_code' => $property->code,
    ])->json('token');

    // Submit price change for own property succeeds without owner_phone
    $this->withHeader('X-Owner-Token', $token)
        ->postJson('/api/v1/owner/portal/requests', [
            'property_code' => $property->code,
            'request_type' => OwnerRequestType::PriceChange->value,
            'new_asking_price' => 2750000,
            'notes' => 'تحديث السعر',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.property_code', $property->code);

    // Submitting for another owner's property is rejected
    $this->withHeader('X-Owner-Token', $token)
        ->postJson('/api/v1/owner/portal/requests', [
            'property_code' => $otherProperty->code,
            'request_type' => OwnerRequestType::ReportSold->value,
        ])
        ->assertStatus(422);

    // Logout revokes token
    $this->withHeader('X-Owner-Token', $token)
        ->postJson('/api/v1/owner/portal/logout')
        ->assertOk();

    $this->withHeader('X-Owner-Token', $token)
        ->getJson('/api/v1/owner/portal/dashboard')
        ->assertStatus(401);
});

it('renders and operates the livewire web owner portal end-to-end', function (): void {
    [$owner, $property] = createOwnerWithProperty('01022334455', 'BS-900301');

    $this->get('/owner/portal')->assertOk();

    Livewire::test(OwnerPortalPage::class)
        ->set('ownerPhone', '01022334455')
        ->set('referenceCode', $property->code)
        ->call('login')
        ->assertHasNoErrors()
        ->assertSee($owner->name)
        ->assertSee($property->code)
        ->set('selectedPropertyCode', $property->code)
        ->set('requestType', OwnerRequestType::PriceChange->value)
        ->set('newAskingPrice', '2900000')
        ->call('submitChangeRequest')
        ->assertHasNoErrors()
        ->assertSee('REQ-')
        ->call('logout')
        ->assertSee(__('owners.portal.login_title'));
});

it('registers and upserts staff push notification device tokens', function (): void {
    $this->postJson('/api/v1/staff/device-tokens', [
        'platform' => 'android',
        'token' => 'fcm-token-1234567890',
    ])->assertStatus(401);

    $agent = User::factory()->create();
    $agent->assignRole(UserRole::Agent->value);
    $bearer = $agent->createToken('flutter-test')->plainTextToken;

    $this->withToken($bearer)
        ->postJson('/api/v1/staff/device-tokens', [
            'platform' => 'android',
            'token' => 'fcm-token-1234567890',
            'device_name' => 'Pixel 9',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.platform', 'android')
        ->assertJsonPath('data.device_name', 'Pixel 9');

    $this->withToken($bearer)
        ->postJson('/api/v1/staff/device-tokens', [
            'platform' => 'android',
            'token' => 'fcm-token-1234567890',
            'device_name' => 'Pixel 9 Pro',
        ])
        ->assertStatus(201)
        ->assertJsonPath('data.device_name', 'Pixel 9 Pro');
});
