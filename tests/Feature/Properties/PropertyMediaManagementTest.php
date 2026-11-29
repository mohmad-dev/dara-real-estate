<?php

use App\Domains\Properties\Actions\ApprovePropertyPhotoAction;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\DeletePropertyMediaAction;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\LocationType;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Enums\ReviewStatus;
use App\Domains\Properties\Models\Location;
use App\Domains\Properties\Models\Property;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    Storage::fake('public');
    Storage::fake('private');
    app(PermissionRegistrar::class)->forgetCachedPermissions();
    $this->seed(RoleAndPermissionSeeder::class);
});

it('attaches, approves, and deletes property media with strict permission enforcement', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $agent = User::factory()->create();
    $agent->assignRole(UserRole::Agent->value);

    $location = Location::create([
        'name_ar' => 'حي الزهور',
        'name_normalized' => 'حي الزهور',
        'slug' => 'zohour-media-test',
        'type' => LocationType::District,
        'is_active' => true,
    ]);

    $property = Property::create([
        'code' => 'BS-880001',
        'slug' => 'media-test-unit',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $location->id,
        'assigned_agent_id' => $agent->id,
        'category' => PropertyCategory::Apartment,
        'area_sqm' => '145.00',
        'finishing_status' => FinishingStatus::SuperLux,
        'title_ar' => 'وحدة اختبار الصور',
        'features' => [],
        'search_text_normalized' => 'وحدة اختبار الصور',
        'review_status' => ReviewStatus::Approved,
    ]);

    $pendingPhoto = UploadedFile::fake()->image('owner-upload.jpg', 800, 600);
    $attachedPending = app(AttachPropertyMediaAction::class)->execute(
        $property,
        $pendingPhoto,
        AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS,
        $agent,
    );

    expect($attachedPending->collection_name)->toBe(AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS);

    $approved = app(ApprovePropertyPhotoAction::class)->execute($property, $attachedPending, $admin);
    expect($approved->collection_name)->toBe(AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS);

    expect(fn () => app(DeletePropertyMediaAction::class)->execute($property, $approved, $agent))
        ->toThrow(AuthorizationException::class);

    app(DeletePropertyMediaAction::class)->execute($property, $approved, $admin);
    expect($property->fresh()?->getMedia(AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS))->toHaveCount(0);
});

it('renders property edit page with MediaRelationManager for admin', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $location = Location::create([
        'name_ar' => 'بني سويف الجديدة',
        'name_normalized' => 'بني سويف الجديدة',
        'slug' => 'new-bs-media-page',
        'type' => LocationType::City,
        'is_active' => true,
    ]);

    $property = Property::create([
        'code' => 'BS-880002',
        'slug' => 'media-page-unit',
        'source_type' => PropertySourceType::DirectOwner,
        'location_id' => $location->id,
        'category' => PropertyCategory::Villa,
        'area_sqm' => '300.00',
        'finishing_status' => FinishingStatus::Finished,
        'title_ar' => 'فيلا بصفحة الصور',
        'features' => [],
        'search_text_normalized' => 'فيلا بصفحة الصور',
        'review_status' => ReviewStatus::Approved,
    ]);

    $this->actingAs($admin)
        ->get('/admin/properties/'.$property->getKey().'/edit')
        ->assertOk()
        ->assertSee(__('properties.media.plural'), false);
});
