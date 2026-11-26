<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Domains\Customers\Actions\UpsertCustomerAction;
use App\Domains\Customers\Data\UpsertCustomerData;
use App\Domains\Customers\Enums\ContactChannel;
use App\Domains\Customers\Enums\CustomerSource;
use App\Domains\Customers\Enums\CustomerStatus;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateCustomer extends CreateRecord
{
    protected static string $resource = CustomerResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();
        assert($actor instanceof User);

        /** @var array<int, int> $locationIds */
        $locationIds = array_values(array_map('intval', (array) ($data['preferred_location_ids'] ?? [])));

        /** @var array<int, string> $categories */
        $categories = array_values(array_map('strval', (array) ($data['desired_categories'] ?? [])));

        return app(UpsertCustomerAction::class)->execute(
            new UpsertCustomerData(
                name: (string) $data['name'],
                phone: (string) $data['phone'],
                source: CustomerSource::from((string) $data['source']),
                preferredContactChannel: ContactChannel::from((string) $data['preferred_contact_channel']),
                status: CustomerStatus::from((string) $data['status']),
                budgetMin: filled($data['budget_min'] ?? null) ? number_format((float) $data['budget_min'], 2, '.', '') : null,
                budgetMax: filled($data['budget_max'] ?? null) ? number_format((float) $data['budget_max'], 2, '.', '') : null,
                preferredLocationIds: $locationIds,
                desiredCategories: $categories,
                requirementsNotes: isset($data['requirements_notes']) ? (string) $data['requirements_notes'] : null,
                assignedAgentId: isset($data['assigned_agent_id']) ? (int) $data['assigned_agent_id'] : null,
            ),
            $actor,
        );
    }
}
