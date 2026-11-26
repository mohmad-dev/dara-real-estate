<?php

use App\Domains\Owners\Enums\OwnerRequestStatus;
use App\Domains\Owners\Enums\OwnerRequestType;
use App\Domains\Owners\Enums\OwnerType;
use App\Domains\Owners\Events\OwnerRequestReviewed;
use App\Domains\Owners\Events\OwnerRequestSubmitted;
use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerRequest;
use App\Domains\Properties\Actions\ReviewOwnerRequestAction;
use App\Domains\Properties\Actions\SaveListingAction;
use App\Domains\Properties\Actions\SubmitOwnerChangeRequestAction;
use App\Domains\Properties\Actions\SubmitPublicOwnerPropertyAction;
use App\Domains\Properties\Actions\TransitionListingStatusAction;
use App\Domains\Properties\Data\ReviewOwnerRequestData;
use App\Domains\Properties\Data\SaveListingData;
use App\Domains\Properties\Data\SubmitOwnerChangeRequestData;
use App\Domains\Properties\Data\SubmitPublicOwnerPropertyData;
use App\Domains\Properties\Data\TransitionListingStatusData;
use App\Domains\Properties\Enums\AvailabilityStatus;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\OfferType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PublicationStatus;
use App\Domains\Properties\Enums\RentPeriod;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Events\ListingPriceUpdated;
use App\Domains\Properties\Models\Listing;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Livewire\Owners\SubmitChangeRequestPage;
use App\Livewire\Owners\SubmitPropertyPage;
use App\Livewire\Owners\TrackSubmissionPage;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function makeRequestReviewer(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
});

it('serves public RTL Livewire owner routes without authentication', function (): void {
    $this->get(route('owners.submit'))->assertOk()->assertSee('dir="rtl"', false);
    $this->get(route('owners.request'))->assertOk()->assertSee('dir="rtl"', false);
    $this->get(route('owners.track'))->assertOk()->assertSee('dir="rtl"', false);
});

it('submits a public owner property with private photos and separate consents and lets managers approve and publish it', function (): void {
    Storage::fake('public');
    Storage::fake('private');
    Event::fake([OwnerRequestSubmitted::class, OwnerRequestReviewed::class]);

    $location = Location::query()->where('slug', 'new-beni-suef')->firstOrFail();
    $photo = UploadedFile::fake()->image('apartment.jpg', 900, 600);

    $component = Livewire::test(SubmitPropertyPage::class)
        ->set('ownerName', 'طارق عبد الله')
        ->set('ownerPhone', '01055443322')
        ->set('ownerType', OwnerType::Individual->value)
        ->set('titleAr', 'شقة ١٦٠ متر بمدينة بني سويف الجديدة')
        ->set('locationId', (string) $location->id)
        ->set('category', PropertyCategory::Apartment->value)
        ->set('finishingStatus', FinishingStatus::SuperLux->value)
        ->set('areaSqm', '160')
        ->set('offerType', OfferType::Sale->value)
        ->set('askingPrice', '2400000')
        ->set('acceptsCash', true)
        ->set('ownerConsentGranted', true)
        ->set('marketingConsentGranted', false)
        ->set('photos', [$photo])
        ->call('submit')
        ->assertHasNoErrors();

    /** @var string $trackingCode */
    $trackingCode = $component->get('submittedTrackingCode');
    expect($trackingCode)->toStartWith('REQ-');

    Event::assertDispatched(OwnerRequestSubmitted::class);

    /** @var OwnerRequest $request */
    $request = OwnerRequest::query()->where('tracking_code', $trackingCode)->firstOrFail();
    $property = Property::query()->findOrFail($request->property_id);
    $listing = Listing::query()->findOrFail($request->listing_id);

    expect($property->review_status)->toBe(ReviewStatus::Pending)
        ->and($listing->publication_status)->toBe(PublicationStatus::Draft)
        ->and($property->getMedia('pending_owner_photos'))->toHaveCount(1)
        ->and($property->getFirstMedia('pending_owner_photos')?->disk)->toBe('private')
        ->and($property->getMedia('public_photos'))->toHaveCount(0);

    $consents = DB::table('consents')->where('owner_id', $request->owner_id)->pluck('granted', 'purpose')->all();
    expect($consents)->toBe([
        'owner_submission' => true,
        'marketing' => false,
    ]);

    Livewire::test(TrackSubmissionPage::class, ['trackingCode' => $trackingCode])
        ->assertSet('result.tracking_code', $trackingCode)
        ->assertSet('result.property_code', $property->code)
        ->assertDontSee('01055443322')
        ->assertDontSee('طارق عبد الله');

    $manager = makeRequestReviewer(UserRole::Manager);

    $reviewed = app(ReviewOwnerRequestAction::class)->execute(
        $request,
        new ReviewOwnerRequestData(
            approved: true,
            reviewNotes: 'تمت المطابقة مع المالك هاتفياً.',
            publishListingOnApproval: true,
        ),
        $manager,
    );

    $property->refresh();
    $listing->refresh();

    expect($reviewed->status)->toBe(OwnerRequestStatus::Approved)
        ->and($property->review_status)->toBe(ReviewStatus::Approved)
        ->and($listing->review_status)->toBe(ReviewStatus::Approved)
        ->and($listing->publication_status)->toBe(PublicationStatus::Published);

    Event::assertDispatched(OwnerRequestReviewed::class);
});

it('handles price change, report rented (auto-hiding undisclosed sale listings), and report sold requests', function (): void {
    Storage::fake('private');
    Event::fake([ListingPriceUpdated::class]);

    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();
    $manager = makeRequestReviewer(UserRole::Manager);

    $submission = app(SubmitPublicOwnerPropertyAction::class)->execute(
        new SubmitPublicOwnerPropertyData(
            ownerName: 'نجلاء سمير',
            ownerPhone: '01122334455',
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة مميزة للبيع والإيجار',
            offerType: OfferType::Sale,
            askingPrice: '1800000.00',
            ownerConsentGranted: true,
        ),
    );

    app(ReviewOwnerRequestAction::class)->execute(
        $submission,
        new ReviewOwnerRequestData(approved: true, publishListingOnApproval: true),
        $manager,
    );

    $property = Property::query()->findOrFail($submission->property_id);
    $saleListing = Listing::query()->findOrFail($submission->listing_id);

    // Add an active rent listing on the same property
    $rentListing = app(SaveListingAction::class)->execute(
        $property,
        new SaveListingData(
            offerType: OfferType::Rent,
            askingPrice: '9000.00',
            rentPeriod: RentPeriod::Monthly,
        ),
        $manager,
    );
    $rentListing = app(TransitionListingStatusAction::class)->execute(
        $rentListing,
        new TransitionListingStatusData(PublicationStatus::Published, $rentListing->version),
        $manager,
    );

    // Reject unmatched phone/code cleanly
    Livewire::test(SubmitChangeRequestPage::class)
        ->set('ownerPhone', '01099999999')
        ->set('propertyCode', $property->code)
        ->set('requestType', OwnerRequestType::PriceChange->value)
        ->set('newAskingPrice', '1950000')
        ->call('submit')
        ->assertHasErrors(['propertyCode']);

    // Owner submits PriceChange for Sale listing
    $priceRequest = app(SubmitOwnerChangeRequestAction::class)->execute(
        new SubmitOwnerChangeRequestData(
            ownerPhone: '01122334455',
            propertyCode: $property->code,
            requestType: OwnerRequestType::PriceChange,
            newAskingPrice: '1950000.00',
            offerType: OfferType::Sale,
        ),
    );

    app(ReviewOwnerRequestAction::class)->execute(
        $priceRequest,
        new ReviewOwnerRequestData(approved: true),
        $manager,
    );

    expect($saleListing->refresh()->asking_price)->toBe('1950000.00');
    Event::assertDispatched(ListingPriceUpdated::class);

    // Owner reports property rented -> rent listing closes AND undisclosed sale listing is hidden
    $rentedRequest = app(SubmitOwnerChangeRequestAction::class)->execute(
        new SubmitOwnerChangeRequestData(
            ownerPhone: '01122334455',
            propertyCode: $property->code,
            requestType: OwnerRequestType::ReportRented,
            notes: 'تم تأجير الوحدة لمدة سنة.',
        ),
    );

    app(ReviewOwnerRequestAction::class)->execute(
        $rentedRequest,
        new ReviewOwnerRequestData(approved: true),
        $manager,
    );

    expect($property->refresh()->availability_status)->toBe(AvailabilityStatus::Rented)
        ->and($rentListing->refresh()->publication_status)->toBe(PublicationStatus::Closed)
        ->and($saleListing->refresh()->publication_status)->toBe(PublicationStatus::Hidden);

    // Owner reports property sold -> property becomes Sold and hidden sale listing closes
    $soldRequest = app(SubmitOwnerChangeRequestAction::class)->execute(
        new SubmitOwnerChangeRequestData(
            ownerPhone: '01122334455',
            propertyCode: $property->code,
            requestType: OwnerRequestType::ReportSold,
        ),
    );

    app(ReviewOwnerRequestAction::class)->execute(
        $soldRequest,
        new ReviewOwnerRequestData(approved: true),
        $manager,
    );

    expect($property->refresh()->availability_status)->toBe(AvailabilityStatus::Sold)
        ->and($saleListing->refresh()->publication_status)->toBe(PublicationStatus::Closed);
});
