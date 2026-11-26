<?php

namespace App\Domains\Owners\Actions;

use App\Domains\Owners\Models\Owner;
use App\Domains\Owners\Models\OwnerPortalToken;

final class ResolveOwnerPortalTokenAction
{
    public function execute(?string $plainToken): ?Owner
    {
        if ($plainToken === null || trim($plainToken) === '') {
            return null;
        }

        /** @var ?OwnerPortalToken $token */
        $token = OwnerPortalToken::query()
            ->active()
            ->with('owner')
            ->where('token_hash', OwnerPortalToken::hashPlainToken($plainToken))
            ->first();

        if ($token === null || $token->owner === null) {
            return null;
        }

        $token->forceFill([
            'last_used_at' => now(),
        ])->save();

        return $token->owner;
    }
}
