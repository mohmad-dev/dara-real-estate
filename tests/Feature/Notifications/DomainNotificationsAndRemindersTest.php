<?php

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Domains\Customers\Enums\InquiryStatus;
use App\Domains\Customers\Enums\InquiryType;
use App\Domains\Customers\Enums\InteractionChannel;
use App\Domains\Customers\Events\InquiryReceived;
use App\Domains\Customers\Models\Customer;
use App\Domains\Customers\Models\CustomerInteraction;
use App\Domains\Customers\Models\Inquiry;
use App\Domains\Deals\Enums\DealStatus;
use App\Domains\Deals\Enums\PaymentMode;
use App\Domains\Deals\Events\DealCreated;
use App\Domains\Deals\Models\Deal;
use App\Domains\Notifications\Actions\SendFollowUpRemindersAction;
use App\Domains\Notifications\Actions\SendVerificationDueRemindersAction;
use App\Domains\Notifications\Notifications\DealCreatedNotification;
use App\Domains\Notifications\Notifications\FollowUpDueReminderNotification;
use App\Domains\Notifications\Notifications\InquiryReceivedNotification;
use App\Domains\Notifications\Notifications\ListingPriceUpdatedNotification;
use App\Domains\Notifications\Notifications\OwnerRequestSubmittedNotification;
use App\Domains\Notifications\Notifications\PropertyVerificationDueReminderNotification;
use App\Domains\Notifications\Notifications\ViewingScheduledNotification;
use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Events\OwnerRequestSubmitted;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use App\Domains\Viewings\Enums\ViewingStatus;
use App\Domains\Viewings\Events\ViewingScheduled;
use App\Domains\Viewings\Models\Viewing;
use App\Models\User;
use App\Support\PhoneCipher;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(BeniSuefLocationsSeeder::class);
});

it('queues filament database and mail notifications on domain events without leaking phone numbers or notifying suspended users', function (): void {
    Notification::fake();

    $agent = User::factory()->create(['status' => UserStatus::Active]);
    $agent->assignRole(UserRole::Agent->value);

    $suspendedManager = User::factory()->create(['status' => UserStatus::Suspended]);
    $suspendedManager->assignRole(UserRole::Manager->value);

    $activeManager = User::factory()->create(['status' => UserStatus::Active]);
    $activeManager->assignRole(UserRole::Manager->value);

    $location = Location::query()->firstOrFail();

    $owner = Owner::create([
        'name' => 'مالك العقار',
        'phone_encrypted' => '+201055551111',
        'phone_hash' => PhoneCipher::hash('+201055551111'),
    ]);

    $property = Property::create([
        'code' => 'BS-900001',
        'slug' => 'bs-900001',
        'source_type' => PropertySourceType::StaffAgent,
        'owner_id' => $owner->getKey(),
        'assigned_agent_id' => $agent->getKey(),
        'location_id' => $location->getKey(),
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '140.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'شقة إشعارات',
        'search_text_normalized' => 'شقه اشعارات',
        'review_status' => ReviewStatus::Approved,
        'availability_status' => AvailabilityStatus::Available,
    ]);

    $listing = Listing::create([
        'property_id' => $property->getKey(),
        'offer_type' => OfferType::Sale,
        'asking_price' => '1800000.00',
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
    ]);

    $customerPhone = '+201077778888';
    $customer = Customer::create([
        'name' => 'أحمد العميل',
        'phone_encrypted' => $customerPhone,
        'phone_hash' => PhoneCipher::hash($customerPhone),
        'preferred_contact_channel' => ContactChannel::Phone,
        'assigned_agent_id' => $agent->getKey(),
        'source' => CustomerSource::WebsiteViewing,
        'status' => CustomerStatus::New,
    ]);

    $inquiry = Inquiry::create([
        'customer_id' => $customer->getKey(),
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'inquiry_type' => InquiryType::ViewingRequest,
        'assigned_agent_id' => $agent->getKey(),
        'status' => InquiryStatus::New,
    ]);

    InquiryReceived::dispatch((int) $inquiry->getKey(), (int) $customer->getKey(), (int) $property->getKey(), InquiryType::ViewingRequest->value);

    Notification::assertSentTo($agent, InquiryReceivedNotification::class, function (InquiryReceivedNotification $notification) use ($agent, $customerPhone): bool {
        expect($notification)->toBeInstanceOf(ShouldQueue::class)
            ->and($notification->via($agent))->toBe(['database', 'mail']);

        $db = $notification->toDatabase($agent);
        expect($db['format'] ?? null)->toBe('filament');

        $serialized = json_encode($db, JSON_UNESCAPED_UNICODE) ?: '';
        expect($serialized)->not->toContain('1077778888')
            ->and($serialized)->not->toContain($customerPhone);

        return true;
    });
    Notification::assertNotSentTo($suspendedManager, InquiryReceivedNotification::class);

    $viewing = Viewing::create([
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'customer_id' => $customer->getKey(),
        'agent_id' => $agent->getKey(),
        'scheduled_at' => now()->addDay(),
        'status' => ViewingStatus::Scheduled,
    ]);

    ViewingScheduled::dispatch((int) $viewing->getKey(), (int) $property->getKey(), (int) $customer->getKey(), (int) $agent->getKey(), $viewing->scheduled_at->toIso8601String());
    Notification::assertSentTo($agent, ViewingScheduledNotification::class);

    $deal = Deal::create([
        'code' => 'DL-900001',
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'customer_id' => $customer->getKey(),
        'assigned_agent_id' => $agent->getKey(),
        'payment_mode' => PaymentMode::Cash,
        'pipeline_status' => DealStatus::New,
    ]);

    DealCreated::dispatch((int) $deal->getKey(), $deal->code, (int) $property->getKey(), (int) $customer->getKey());
    Notification::assertSentTo([$agent, $activeManager], DealCreatedNotification::class);
    Notification::assertNotSentTo($suspendedManager, DealCreatedNotification::class);

    ListingPriceUpdated::dispatch((int) $listing->getKey(), (int) $property->getKey(), '1800000.00', '1750000.00');
    Notification::assertSentTo([$agent, $activeManager], ListingPriceUpdatedNotification::class);

    $ownerRequest = OwnerRequest::create([
        'tracking_code' => 'REQ-2026-ABCDEF12',
        'owner_id' => $owner->getKey(),
        'property_id' => $property->getKey(),
        'listing_id' => $listing->getKey(),
        'request_type' => OwnerRequestType::PriceChange,
        'payload' => ['requested_price' => '1750000.00'],
        'status' => OwnerRequestStatus::Pending,
    ]);

    OwnerRequestSubmitted::dispatch((int) $ownerRequest->getKey(), $ownerRequest->tracking_code, (int) $owner->getKey(), (int) $property->getKey(), OwnerRequestType::PriceChange->value);
    Notification::assertSentTo([$agent, $activeManager], OwnerRequestSubmittedNotification::class);
});

it('sends 30-day verification reminders without auto-hiding published listings and deduplicates within 24 hours', function (): void {
    Notification::fake();

    $agent = User::factory()->create(['status' => UserStatus::Active]);
    $agent->assignRole(UserRole::Agent->value);
    $location = Location::query()->firstOrFail();

    $overdueProperty = Property::create([
        'code' => 'BS-900002',
        'slug' => 'bs-900002',
        'source_type' => PropertySourceType::StaffAgent,
        'assigned_agent_id' => $agent->getKey(),
        'location_id' => $location->getKey(),
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '130.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'عقار متأخر عن التحقق',
        'search_text_normalized' => 'عقار متاخر عن التحقق',
        'review_status' => ReviewStatus::Approved,
        'availability_status' => AvailabilityStatus::Available,
        'last_verified_at' => now()->subDays(31),
        'verification_due_at' => now()->subDay(),
    ]);

    $publishedListing = Listing::create([
        'property_id' => $overdueProperty->getKey(),
        'offer_type' => OfferType::Sale,
        'asking_price' => '1500000.00',
        'review_status' => ReviewStatus::Approved,
        'publication_status' => PublicationStatus::Published,
    ]);

    $firstRunCount = app(SendVerificationDueRemindersAction::class)->execute();
    expect($firstRunCount)->toBe(1);

    Notification::assertSentTo($agent, PropertyVerificationDueReminderNotification::class);

    $overdueProperty->refresh();
    $publishedListing->refresh();
    expect($overdueProperty->availability_status)->toBe(AvailabilityStatus::Available)
        ->and($overdueProperty->verification_notified_at)->not->toBeNull()
        ->and($publishedListing->publication_status)->toBe(PublicationStatus::Published);

    $secondRunCount = app(SendVerificationDueRemindersAction::class)->execute();
    expect($secondRunCount)->toBe(0);
});

it('sends due follow-up reminders once per day and runs scheduled console commands cleanly', function (): void {
    Notification::fake();

    $agent = User::factory()->create(['status' => UserStatus::Active]);
    $agent->assignRole(UserRole::Agent->value);

    $customer = Customer::create([
        'name' => 'عميل متابعة',
        'phone_encrypted' => '+201066665555',
        'phone_hash' => PhoneCipher::hash('+201066665555'),
        'preferred_contact_channel' => ContactChannel::Phone,
        'assigned_agent_id' => $agent->getKey(),
        'source' => CustomerSource::Referral,
        'status' => CustomerStatus::Active,
    ]);

    CustomerInteraction::create([
        'customer_id' => $customer->getKey(),
        'user_id' => $agent->getKey(),
        'channel' => InteractionChannel::Call,
        'summary' => 'اتصال متابعة مستحق الآن',
        'next_follow_up_at' => now()->subHour(),
    ]);

    CustomerInteraction::create([
        'customer_id' => $customer->getKey(),
        'user_id' => $agent->getKey(),
        'channel' => InteractionChannel::WhatsApp,
        'summary' => 'متابعة مستقبلية',
        'next_follow_up_at' => now()->addDays(2),
    ]);

    $firstCount = app(SendFollowUpRemindersAction::class)->execute();
    expect($firstCount)->toBe(1);
    Notification::assertSentTo($agent, FollowUpDueReminderNotification::class);

    $secondCount = app(SendFollowUpRemindersAction::class)->execute();
    expect($secondCount)->toBe(0);

    $this->artisan('brokerage:send-follow-up-reminders')->assertExitCode(0);
    $this->artisan('brokerage:send-verification-reminders')->assertExitCode(0);
    $this->artisan('brokerage:expire-reservations')->assertExitCode(0);
});
