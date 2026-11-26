<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AttachPropertyMediaAction
{
    public const COLLECTION_PUBLIC_PHOTOS = 'public_photos';

    public const COLLECTION_PENDING_PHOTOS = 'pending_owner_photos';

    public const COLLECTION_AGREEMENTS = 'agreement_documents';

    public function execute(Property $property, UploadedFile|string $file, string $collection, ?User $actor = null): Media
    {
        if (! in_array($collection, [
            self::COLLECTION_PUBLIC_PHOTOS,
            self::COLLECTION_PENDING_PHOTOS,
            self::COLLECTION_AGREEMENTS,
        ], true)) {
            throw new InvalidArgumentException("Unsupported media collection: {$collection}");
        }

        if ($actor !== null) {
            if ($collection === self::COLLECTION_PUBLIC_PHOTOS) {
                Gate::forUser($actor)->authorize('approve', $property);
            } else {
                Gate::forUser($actor)->authorize('update', $property);
            }
        } elseif ($collection === self::COLLECTION_PUBLIC_PHOTOS) {
            throw new InvalidArgumentException('Public photos require an authorized actor.');
        }

        $disk = $collection === self::COLLECTION_PUBLIC_PHOTOS ? 'public' : 'private';

        return $property->addMedia($file)->toMediaCollection($collection, $disk);
    }
}
