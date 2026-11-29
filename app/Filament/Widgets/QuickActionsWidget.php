<?php

namespace App\Filament\Widgets;

use App\Domains\Customers\Models\Inquiry;
use App\Domains\Properties\Models\Property;
use App\Domains\Viewings\Models\Viewing;
use App\Filament\Pages\ReportsDashboard;
use App\Filament\Resources\Customers\InquiryResource;
use App\Filament\Resources\Properties\PropertyResource;
use App\Filament\Resources\Viewings\ViewingResource;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class QuickActionsWidget extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.quick-actions-widget';

    /**
     * @return list<array{label: string, description: string, url: string, external: bool, accent: string}>
     */
    public function getActions(): array
    {
        $user = Filament::auth()->user();
        if (! $user instanceof User) {
            return [];
        }

        $actions = [];

        if ($user->can('create', Property::class)) {
            $actions[] = [
                'label' => __('dashboard.quick_actions.new_property'),
                'description' => __('dashboard.quick_actions.new_property_desc'),
                'url' => PropertyResource::getUrl('create'),
                'external' => false,
                'accent' => 'primary',
            ];
        }

        if ($user->can('create', Inquiry::class)) {
            $actions[] = [
                'label' => __('dashboard.quick_actions.new_inquiry'),
                'description' => __('dashboard.quick_actions.new_inquiry_desc'),
                'url' => InquiryResource::getUrl('create'),
                'external' => false,
                'accent' => 'neutral',
            ];
        }

        if ($user->can('create', Viewing::class)) {
            $actions[] = [
                'label' => __('dashboard.quick_actions.schedule_viewing'),
                'description' => __('dashboard.quick_actions.schedule_viewing_desc'),
                'url' => ViewingResource::getUrl('create'),
                'external' => false,
                'accent' => 'neutral',
            ];
        }

        $actions[] = [
            'label' => __('dashboard.quick_actions.map_3d'),
            'description' => __('dashboard.quick_actions.map_3d_desc'),
            'url' => route('public.map'),
            'external' => true,
            'accent' => 'gold',
        ];

        if (ReportsDashboard::canAccess()) {
            $actions[] = [
                'label' => __('dashboard.quick_actions.reports'),
                'description' => __('dashboard.quick_actions.reports_desc'),
                'url' => ReportsDashboard::getUrl(),
                'external' => false,
                'accent' => 'neutral',
            ];
        }

        return $actions;
    }
}
