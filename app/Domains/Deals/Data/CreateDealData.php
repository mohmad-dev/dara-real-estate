<?php

namespace App\Domains\Deals\Data;

use App\Domains\Deals\Enums\PaymentMode;

final readonly class CreateDealData
{
    public function __construct(
        public int $propertyId,
        public int $listingId,
        public int $customerId,
        public int $assignedAgentId,
        public PaymentMode $paymentMode,
        public ?int $installmentPlanId = null,
        public ?string $agreedPrice = null,
        public ?int $commissionAgreementId = null,
    ) {}
}
