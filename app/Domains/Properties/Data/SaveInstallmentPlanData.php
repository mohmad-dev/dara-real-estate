<?php

namespace App\Domains\Properties\Data;

use App\Domains\Properties\Enums\InstallmentFrequency;

final readonly class SaveInstallmentPlanData
{
    /**
     * @param  list<array<string, mixed>>  $extraPayments
     */
    public function __construct(
        public string $planNameAr,
        public string $totalPrice,
        public string $downPayment,
        public int $installmentsCount,
        public string $installmentAmount,
        public InstallmentFrequency $frequency,
        public string $developerOrSeller,
        public bool $isPrimary = false,
        public bool $isActive = true,
        public array $extraPayments = [],
        public ?string $deliveryDate = null,
        public string $extraFees = '0.00',
        public ?string $extraFeesNotes = null,
    ) {}
}
