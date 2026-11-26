<?php

namespace App\Http\Controllers;

use App\Domains\Properties\Models\Property;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PrivatePropertyMediaController extends Controller
{
    public function __invoke(Property $property, Media $media): BinaryFileResponse
    {
        abort_unless(
            $media->model_type === Property::class
            && (int) $media->model_id === (int) $property->getKey()
            && in_array($media->collection_name, ['agreement_documents', 'pending_owner_photos'], true),
            404,
        );

        Gate::authorize('viewPrivateMedia', $property);

        $path = $media->getPath();

        abort_unless(is_file($path), 404);

        return response()->file($path);
    }
}
