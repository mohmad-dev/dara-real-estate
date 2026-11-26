<?php

namespace App\Filament\Pages;

use App\Domains\Reports\Actions\ExportReportAction;
use App\Domains\Reports\Actions\UpsertAgentTargetAction;
use App\Domains\Reports\Data\AgentPerformanceRowData;
use App\Domains\Reports\Data\DemandReportData;
use App\Domains\Reports\Data\ExportReportData;
use App\Domains\Reports\Data\FinancialReportData;
use App\Domains\Reports\Data\OperationalReportData;
use App\Domains\Reports\Data\ReportDateRangeData;
use App\Domains\Reports\Data\UpsertAgentTargetData;
use App\Domains\Reports\Models\AgentTarget;
use App\Domains\Reports\Queries\AgentPerformanceQuery;
use App\Domains\Reports\Queries\DemandReportQuery;
use App\Domains\Reports\Queries\FinancialReportQuery;
use App\Domains\Reports\Queries\OperationalReportQuery;
use App\Domains\Users\Enums\PermissionName;
use App\Domains\Users\Enums\UserRole;
use App\Domains\Users\Enums\UserStatus;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsDashboard extends Page
{
    protected string $view = 'filament.pages.reports-dashboard';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 1;

    public ?string $fromDate = null;

    public ?string $toDate = null;

    public static function getNavigationGroup(): ?string
    {
        return __('navigation.groups.reports');
    }

    public static function getNavigationLabel(): string
    {
        return __('reports.page.navigation_label');
    }

    public function getTitle(): string
    {
        return __('reports.page.title');
    }

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->can(PermissionName::ReportsViewOperational->value)
            || $user->can(PermissionName::ReportsViewFinancial->value)
            || $user->can(PermissionName::ReportsViewOwn->value);
    }

    public function resetFilters(): void
    {
        $this->fromDate = null;
        $this->toDate = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('set_agent_target')
                ->label(__('reports.actions.set_agent_target'))
                ->icon(Heroicon::OutlinedFlag)
                ->color('primary')
                ->visible(fn (): bool => (bool) Filament::auth()->user()?->can('upsert', AgentTarget::class))
                ->schema([
                    Select::make('user_id')
                        ->label(__('reports.agent_columns.agent'))
                        ->options(fn (): array => User::query()
                            ->where('status', UserStatus::Active->value)
                            ->role(UserRole::Agent->value)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->required(),
                    DatePicker::make('period_month')
                        ->label(__('reports.targets.period_month'))
                        ->default(now()->startOfMonth()->toDateString())
                        ->required(),
                    TextInput::make('target_viewings')
                        ->label(__('reports.targets.target_viewings'))
                        ->numeric()
                        ->minValue(0)
                        ->default(10)
                        ->required(),
                    TextInput::make('target_deals')
                        ->label(__('reports.targets.target_deals'))
                        ->numeric()
                        ->minValue(0)
                        ->default(2)
                        ->required(),
                    TextInput::make('target_sales_volume')
                        ->label(__('reports.targets.target_sales_volume'))
                        ->numeric()
                        ->minValue(0)
                        ->default('2000000.00')
                        ->required(),
                    Textarea::make('notes')
                        ->label(__('reports.targets.notes')),
                ])
                ->action(function (array $data): void {
                    $actor = Filament::auth()->user();
                    assert($actor instanceof User);

                    app(UpsertAgentTargetAction::class)->execute(
                        new UpsertAgentTargetData(
                            userId: (int) $data['user_id'],
                            periodMonth: CarbonImmutable::parse((string) $data['period_month']),
                            targetViewings: (int) $data['target_viewings'],
                            targetDeals: (int) $data['target_deals'],
                            targetSalesVolume: number_format((float) $data['target_sales_volume'], 2, '.', ''),
                            notes: isset($data['notes']) ? (string) $data['notes'] : null,
                        ),
                        $actor,
                    );

                    Notification::make()
                        ->title(__('reports.targets.saved_success'))
                        ->success()
                        ->send();
                }),
            Action::make('export_report')
                ->label(__('reports.actions.export_csv'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->visible(fn (): bool => $this->canExportReports())
                ->schema([
                    Select::make('report_type')
                        ->label(__('reports.actions.report_type'))
                        ->options(fn (): array => $this->exportableReportOptions())
                        ->required(),
                    TextInput::make('reason')
                        ->label(__('reports.actions.reason'))
                        ->required()
                        ->maxLength(250),
                ])
                ->action(function (array $data): StreamedResponse {
                    $actor = Filament::auth()->user();
                    assert($actor instanceof User);

                    $range = $this->dateRange();

                    $export = app(ExportReportAction::class)->execute(
                        new ExportReportData(
                            reportType: (string) $data['report_type'],
                            reason: (string) $data['reason'],
                            from: $range->from,
                            to: $range->to,
                        ),
                        $actor,
                    );

                    return response()->streamDownload(static function () use ($export): void {
                        $handle = fopen('php://output', 'wb');
                        if ($handle === false) {
                            return;
                        }

                        fwrite($handle, "\xEF\xBB\xBF");
                        fputcsv($handle, $export['headers']);
                        foreach ($export['rows'] as $row) {
                            fputcsv($handle, $row);
                        }
                        fclose($handle);
                    }, $export['filename']);
                }),
        ];
    }

    public function getOperationalReport(): ?OperationalReportData
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User || ! $user->can(PermissionName::ReportsViewOperational->value)) {
            return null;
        }

        return app(OperationalReportQuery::class)->execute($user, $this->dateRange());
    }

    public function getFinancialReport(): ?FinancialReportData
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User || ! $user->can(PermissionName::ReportsViewFinancial->value)) {
            return null;
        }

        return app(FinancialReportQuery::class)->execute($user, $this->dateRange());
    }

    public function getDemandReport(): ?DemandReportData
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User || ! $user->can(PermissionName::ReportsViewOperational->value)) {
            return null;
        }

        return app(DemandReportQuery::class)->execute($user, $this->dateRange());
    }

    /**
     * @return list<AgentPerformanceRowData>
     */
    public function getAgentPerformanceRows(): array
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        if (
            ! $user->can(PermissionName::ReportsViewOperational->value)
            && ! $user->can(PermissionName::ReportsViewFinancial->value)
            && ! $user->can(PermissionName::ReportsViewOwn->value)
        ) {
            return [];
        }

        return app(AgentPerformanceQuery::class)->execute($user, $this->dateRange());
    }

    public function isOwnAgentScopeOnly(): bool
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return true;
        }

        return ! $user->can(PermissionName::ReportsViewOperational->value)
            && ! $user->can(PermissionName::ReportsViewFinancial->value);
    }

    private function canExportReports(): bool
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        return $user->can(PermissionName::RecordsExport->value)
            && $this->exportableReportOptions() !== [];
    }

    /**
     * @return array<string, string>
     */
    private function exportableReportOptions(): array
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        $options = [];

        if ($user->can(PermissionName::ReportsViewOperational->value)) {
            $options['operational'] = __('reports.report_types.operational');
            $options['demand'] = __('reports.report_types.demand');
        }

        if ($user->can(PermissionName::ReportsViewFinancial->value)) {
            $options['financial'] = __('reports.report_types.financial');
        }

        if (
            $user->can(PermissionName::ReportsViewOperational->value)
            || $user->can(PermissionName::ReportsViewFinancial->value)
            || $user->can(PermissionName::ReportsViewOwn->value)
        ) {
            $options['agent_performance'] = __('reports.report_types.agent_performance');
        }

        return $options;
    }

    private function dateRange(): ReportDateRangeData
    {
        $from = filled($this->fromDate) ? CarbonImmutable::parse((string) $this->fromDate) : null;
        $to = filled($this->toDate) ? CarbonImmutable::parse((string) $this->toDate) : null;

        return new ReportDateRangeData(from: $from, to: $to);
    }
}
