<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class DeletePropertyMediaAction
{
    public function execute(Property $property, Media $media, User $actor): void
    {
        if ($media->model_type !== Property::class || (int) $media->model_id !== (int) $property->getKey()) {
            throw new InvalidArgumentException('Media item does not belong to this property.');
        }

        if ($media->collection_name === AttachPropertyMediaAction::COLLECTION_PUBLIC_PHOTOS) {
            Gate::forUser($actor)->authorize('approve', $property);
        } else {
            Gate::forUser($actor)->authorize('update', $property);
        }

        $media->delete();
    }
}
