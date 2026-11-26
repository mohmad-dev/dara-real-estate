<?php

namespace App\Domains\Users\Actions;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final class RevokeApiTokenAction
{
    public function execute(User $actor): void
    {
        /** @var mixed $token */
        $token = $actor->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }
}
