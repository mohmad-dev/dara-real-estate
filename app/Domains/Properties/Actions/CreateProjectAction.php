<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\CreateProjectData;
use App\Domains\Properties\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

final class CreateProjectAction
{
    public function execute(CreateProjectData $data, User $actor): Project
    {
        Gate::forUser($actor)->authorize('create', Project::class);

        $slugBase = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', $data->nameAr), '-');
        if ($slugBase === '') {
            $slugBase = 'project';
        }
        $slug = $slugBase.'-'.Str::lower(Str::random(5));

        return Project::create([
            'location_id' => $data->locationId,
            'name_ar' => $data->nameAr,
            'developer_name' => $data->developerName,
            'slug' => $slug,
            'description_ar' => $data->descriptionAr,
            'delivery_year' => $data->deliveryYear,
            'is_active' => $data->isActive,
        ]);
    }
}
