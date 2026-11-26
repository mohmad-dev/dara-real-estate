<?php

namespace App\Domains\Properties\Data;

final readonly class UpdateProjectData
{
    public function __construct(
        public int $locationId,
        public string $nameAr,
        public ?string $developerName = null,
        public ?string $descriptionAr = null,
        public ?int $deliveryYear = null,
        public bool $isActive = true,
    ) {}
}
