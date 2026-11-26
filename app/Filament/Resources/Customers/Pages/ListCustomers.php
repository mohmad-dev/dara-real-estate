<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Domains\Customers\Actions\ExportCustomersAction;
use App\Domains\Customers\Data\ExportCustomersData;
use App\Domains\Customers\Models\Customer;
use App\Domains\Users\Enums\PermissionName;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('export_csv')
                ->label(__('customers.customers.actions.export_csv'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => (bool) Filament::auth()->user()?->can('export', Customer::class))
                ->schema([
                    TextInput::make('reason')
                        ->label(__('customers.customers.fields.export_reason'))
                        ->required()
                        ->maxLength(250),
                    Toggle::make('include_unmasked_phones')
                        ->label(__('customers.customers.fields.include_unmasked_phones'))
                        ->default(false)
                        ->visible(fn (): bool => (bool) Filament::auth()->user()?->can(PermissionName::CustomersRevealPhone->value)),
                ])
                ->action(function (array $data): StreamedResponse {
                    $actor = Filament::auth()->user();
                    assert($actor instanceof User);

                    $rows = app(ExportCustomersAction::class)->execute(
                        new ExportCustomersData(
                            reason: (string) $data['reason'],
                            includeUnmaskedPhones: (bool) ($data['include_unmasked_phones'] ?? false),
                        ),
                        $actor,
                    );

                    return response()->streamDownload(static function () use ($rows): void {
                        $handle = fopen('php://output', 'wb');
                        if ($handle === false) {
                            return;
                        }

                        fwrite($handle, "\xEF\xBB\xBF");
                        fputcsv($handle, ['id', 'name', 'phone', 'preferred_contact_channel', 'status', 'source', 'assigned_agent', 'created_at']);
                        foreach ($rows as $row) {
                            fputcsv($handle, $row);
                        }
                        fclose($handle);
                    }, 'customers-export-'.now()->format('Y-m-d-His').'.csv');
                }),
        ];
    }
}
