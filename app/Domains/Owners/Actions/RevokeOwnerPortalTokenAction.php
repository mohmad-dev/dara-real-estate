<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Models\OwnerPortalToken;

final class RevokeOwnerPortalTokenAction
{
    public function execute(?string $plainToken): bool
    {
        if ($plainToken === null || trim($plainToken) === '') {
            return false;
        }

        $updated = OwnerPortalToken::query()
            ->active()
            ->where('token_hash', OwnerPortalToken::hashPlainToken($plainToken))
            ->update(['revoked_at' => now()]);

        return $updated > 0;
    }
}
