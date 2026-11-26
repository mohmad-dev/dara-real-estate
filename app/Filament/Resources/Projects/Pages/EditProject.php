<?php

namespace App\Filament\Resources\Projects\Pages;

use App\Domains\Properties\Actions\UpdateProjectAction;
use App\Domains\Properties\Data\UpdateProjectData;
use App\Domains\Properties\Models\Project;
use App\Filament\Resources\Projects\ProjectResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User && $record instanceof Project);

        return app(UpdateProjectAction::class)->execute(
            $record,
            new UpdateProjectData(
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
