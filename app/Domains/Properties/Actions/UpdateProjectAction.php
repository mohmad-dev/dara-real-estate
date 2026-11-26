<?php

namespace App\Domains\Properties\Actions;

use App\Domains\Properties\Data\UpdateProjectData;
use App\Domains\Properties\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class UpdateProjectAction
{
    public function execute(Project $project, UpdateProjectData $data, User $actor): Project
    {
        Gate::forUser($actor)->authorize('update', $project);

        $project->update([
            'location_id' => $data->locationId,
            'name_ar' => $data->nameAr,
            'developer_name' => $data->developerName,
            'description_ar' => $data->descriptionAr,
            'delivery_year' => $data->deliveryYear,
            'is_active' => $data->isActive,
        ]);

        return $project;
    }
}
