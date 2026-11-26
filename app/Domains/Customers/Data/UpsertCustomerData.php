<?php

namespace App\Domains\Customers\Data;

use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;

final readonly class UpsertCustomerData
{
    /**
     * @param  array<int, int>  $preferredLocationIds
     * @param  array<int, string>  $desiredCategories
     */
    public function __construct(
        public string $name,
        public string $phone,
        public CustomerSource $source = CustomerSource::WalkIn,
        public ContactChannel $preferredContactChannel = ContactChannel::Phone,
        public CustomerStatus $status = CustomerStatus::New,
        public ?string $budgetMin = null,
        public ?string $budgetMax = null,
        public array $preferredLocationIds = [],
        public array $desiredCategories = [],
        public ?string $requirementsNotes = null,
        public ?int $assignedAgentId = null,
    ) {}
}
