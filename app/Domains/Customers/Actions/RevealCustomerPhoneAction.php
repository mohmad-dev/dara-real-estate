<?php

namespace App\Domains\Customers\Actions;

use App\Domains\Customers\Data\RevealCustomerPhoneData;
use App\Domains\Customers\Exceptions\PhoneRevealRateLimitExceededException;
use App\Domains\Customers\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;

final class RevealCustomerPhoneAction
{
    public function execute(Customer $customer, RevealCustomerPhoneData $data, User $actor): string
    {
        Gate::forUser($actor)->authorize('revealPhone', $customer);

        $reason = trim($data->reason);
        if ($reason === '') {
            throw new InvalidArgumentException('A reason is required to reveal a customer phone number.');
        }

        $rateKey = 'customer-phone-reveal:'.$actor->getKey();
        $maxPerMinute = max(1, (int) config('brokerage.phone_reveal_rate_limit_per_minute', 10));

        if (RateLimiter::tooManyAttempts($rateKey, $maxPerMinute)) {
            throw new PhoneRevealRateLimitExceededException('Phone reveal rate limit exceeded. Please try again later.');
        }

        RateLimiter::hit($rateKey, 60);

        $ipHash = filled($data->ipAddress)
            ? hash_hmac('sha256', (string) $data->ipAddress, (string) config('brokerage.phone_hmac_key', ''))
            : null;

        activity()
            ->causedBy($actor)
            ->performedOn($customer)
            ->event('phone_revealed')
            ->withProperties([
                'target_type' => 'customer',
                'target_id' => $customer->getKey(),
                'reason' => $reason,
                'ip_hash' => $ipHash,
            ])
            ->log('Customer phone revealed');

        return (string) $customer->phone_encrypted;
    }
}
