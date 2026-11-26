<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class ApprovePropertyPhotoAction
{
    public function execute(Property $property, Media $media, User $actor): Media
    {
        Gate::forUser($actor)->authorize('approve', $property);

        if ($media->model_type !== Property::class
            || (int) $media->model_id !== (int) $property->getKey()
            || $media->collection_name !== AttachPropertyMediaAction::COLLECTION_PENDING_PHOTOS) {
            throw new InvalidArgumentException('Media item does not belong to this property pending photos.');
        }

        return DB::transaction(function () use ($property, $media): Media {
            $approved = $property->addMedia($media->getPath())
                ->preservingOriginal()
                ->toMediaCollection(AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS, 'public');

            $media->delete();

            return $approved;
        });
    }
}
