<?php

namespace App\Support;

use Illuminate\Support\Facades\RateLimiter;

final class PublicFormRateLimiter
{
    public static function attempt(string $bucket, ?string $ip, int $maxAttempts = 5, int $decaySeconds = 60): bool
    {
        $key = sprintf(
            'public_form:%s:%s',
            $bucket,
            sha1((string) ($ip !== null && $ip !== '' ? $ip : 'unknown')),
        );

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        RateLimiter::hit($key, $decaySeconds);

        return true;
    }
}
