<?php

namespace App\Domains\Customers\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class InquiryReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $inquiryId,
        public readonly int $customerId,
        public readonly ?int $propertyId,
        public readonly string $inquiryType,
    ) {}
}
