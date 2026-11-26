<?php

namespace App\Filament\Resources\Users\Pages;

use App\Domains\Users\Actions\CreateUserAction;
use App\Domains\Users\Data\CreateUserData;
use App\Domains\Users\Enums\UserRole;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        return app(CreateUserAction::class)->execute(
            new CreateUserData(
                name: (string) $data['name'],
                email: (string) $data['email'],
                password: (string) $data['password'],
                role: UserRole::from((string) $data['role']),
                phone: isset($data['phone']) ? (string) $data['phone'] : null,
            ),
            $actor,
        );
    }
}
