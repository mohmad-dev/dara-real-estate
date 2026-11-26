<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Domains\Properties\Actions\CreateProjectAction;
use App\Domains\Properties\Data\CreateProjectData;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateProjectAction::class)->execute(
            new CreateProjectData(
                locationId: (int) $data['location_id'],
                nameAr: (string) $data['name_ar'],
                developerName: isset($data['developer_name']) ? (string) $data['developer_name'] : null,
                descriptionAr: isset($data['description_ar']) ? (string) $data['description_ar'] : null,
                deliveryYear: isset($data['delivery_year']) ? (int) $data['delivery_year'] : null,
                isActive: (bool) ($data['is_active'] ?? true),
            ),
            $actor,
        );
    }
}
