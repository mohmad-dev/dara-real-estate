<?php

namespace App\Domains\Properties\Data;

final readonly class DuplicatePropertyCandidateData
{
    /**
     * @param  list<string>  $reasons
     */
    public function __construct(
        public int $propertyId,
        public string $code,
        public string $titleAr,
        public string $areaSqm,
        public string $categoryLabel,
        public string $reviewStatusLabel,
        public string $availabilityStatusLabel,
        public float $addressSimilarity,
        public int $confidenceScore,
        public array $reasons,
    ) {}
}
