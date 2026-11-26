<?php

use App\Domains\Properties\Actions\ApprovePropertyPhotoAction;
use App\Domains\Properties\Actions\AttachPropertyMediaAction;
use App\Domains\Properties\Actions\CreatePropertyAction;
use App\Domains\Properties\Data\CreatePropertyData;
use App\Domains\Properties\Enums\FinishingStatus;
use App\Domains\Properties\Enums\PropertyCategory;
use App\Domains\Properties\Enums\PropertySourceType;
use App\Domains\Properties\Models\Location;
use App\Domains\Users\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BeniSuefLocationsSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed([RoleAndPermissionSeeder::class, BeniSuefLocationsSeeder::class]);
    Storage::fake('public');
    Storage::fake('private');
});

function createJpegWithExif(string $name = 'photo.jpg'): UploadedFile
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'prop_img_').'.jpg';

    if (extension_loaded('imagick')) {
        $imagick = new Imagick;
        $imagick->newImage(100, 100, new ImagickPixel('#1e3a8a'));
        $imagick->setImageFormat('jpeg');
        $imagick->setImageProperty('exif:Make', 'BrokerageTestCam');
        $imagick->writeImage($tmpPath);
        $imagick->destroy();
    } else {
        $image = imagecreatetruecolor(100, 100);
        imagejpeg($image, $tmpPath, 90);
        imagedestroy($image);
    }

    return new UploadedFile($tmpPath, $name, 'image/jpeg', null, true);
}

it('stores agreements and unapproved owner photos on the private disk and enforces download authorization', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);

    $assignedAgent = User::factory()->create();
    $assignedAgent->assignRole(UserRole::Agent->value);

    $otherAgent = User::factory()->create();
    $otherAgent->assignRole(UserRole::Agent->value);

    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(
            sourceType: PropertySourceType::DirectOwner,
            locationId: $location->id,
            category: PropertyCategory::Apartment,
            areaSqm: '130.00',
            finishingStatus: FinishingStatus::Finished,
            titleAr: 'شقة بملفات خاصة',
            assignedAgentId: $assignedAgent->id,
        ),
        $assignedAgent,
    );

    $agreement = app(AttachPropertyMediaAction::class)->execute(
        $property,
        UploadedFile::fake()->createWithContent('agreement.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
        AttachPropertyMediaAction::COLLECTION_AGREEMENTS,
        $assignedAgent,
    );

    $pendingPhoto = app(AttachPropertyMediaAction::class)->execute(
        $property,
        createJpegWithExif('owner-upload.jpg'),
        AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS,
        null,
    );

    expect($agreement->disk)->toBe('private')
        ->and($pendingPhoto->disk)->toBe('private')
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();

    $url = route('properties.private-media.download', ['property' => $property, 'media' => $agreement]);

    $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
    $this->actingAs($otherAgent)->get($url)->assertForbidden();
    $this->actingAs($assignedAgent)->get($url)->assertOk();
    $this->actingAs($manager)->get($url)->assertOk();
});

it('approves pending photos to public disk as EXIF-stripped WebP conversions', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(UserRole::Manager->value);
    $location = Location::query()->where('slug', 'hay-el-zohour')->firstOrFail();

    $property = app(CreatePropertyAction::class)->execute(
        new CreatePropertyData(PropertySourceType::DirectOwner, $location->id, PropertyCategory::Apartment, '130.00', FinishingStatus::Finished, 'شقة للصور المعتمدة'),
        $manager,
    );

    $pending = app(AttachPropertyMediaAction::class)->execute(
        $property,
        createJpegWithExif('living-room.jpg'),
        AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS,
        null,
    );

    $approved = app(ApprovePropertyPhotoAction::class)->execute($property, $pending, $manager);

    $thumbPath = $approved->getPath('thumb');
    $cardPath = $approved->getPath('card');
    $galleryPath = $approved->getPath('gallery');

    expect($approved->disk)->toBe('public')
        ->and($approved->collection_name)->toBe(AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS)
        ->and($property->getMedia(AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS))->toHaveCount(0)
        ->and($thumbPath)->toEndWith('.webp')
        ->and($cardPath)->toEndWith('.webp')
        ->and($galleryPath)->toEndWith('.webp')
        ->and(is_file($thumbPath))->toBeTrue()
        ->and(mime_content_type($thumbPath))->toBe('image/webp')
        ->and(@exif_read_data($thumbPath))->toBeFalse();
});
