<?php

namespace App\Domains\Finance\Data;

use App\Domains\Finance\Enums\PaymentMethod;
use Carbon\CarbonInterface;

final readonly class RecordPaymentData
{
    public function __construct(
        public string $amount,
        public PaymentMethod $paymentMethod,
        public ?string $referenceNumber = null,
        public ?CarbonInterface $paidAt = null,
        public ?string $notes = null,
    ) {}
}
