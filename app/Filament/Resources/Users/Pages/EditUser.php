<?php

namespace App\Filament\Resources\Users\Pages;

use App\Domains\Users\Actions\UpdateUserAction;
use App\Domains\Users\Data\UpdateUserData;
use App\Domains\Users\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User && $record instanceof User);

        return app(UpdateUserAction::class)->execute(
            $record,
            new UpdateUserData(
                name: (string) $data['name'],
                email: (string) $data['email'],
                role: UserRole::from((string) $data['role']),
                password: isset($data['password']) ? (string) $data['password'] : null,
                phone: isset($data['phone']) ? (string) $data['phone'] : null,
            ),
            $actor,
        );
    }
}
