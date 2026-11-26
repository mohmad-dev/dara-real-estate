<?php

arch('domains never depend on transport layers')
    ->expect('App\Domains')
    ->not->toUse(['App\Filament', 'App\Http', 'App\Livewire']);

arch('support primitives stay framework-light and domain-free')
    ->expect('App\Support')
    ->not->toUse(['App\Domains', 'App\Filament', 'App\Http', 'App\Livewire']);

arch('users domain does not depend on higher domains')
    ->expect('App\Domains\Users')
    ->not->toUse([
        'App\Domains\Properties',
        'App\Domains\Owners',
        'App\Domains\Customers',
        'App\Domains\Viewings',
        'App\Domains\Deals',
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('owners domain never depends on properties or higher domains')
    ->expect('App\Domains\Owners')
    ->not->toUse([
        'App\Domains\Properties',
        'App\Domains\Customers',
        'App\Domains\Viewings',
        'App\Domains\Deals',
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('properties domain does not depend on CRM, viewings, deals, finance, notifications or reports')
    ->expect('App\Domains\Properties')
    ->not->toUse([
        'App\Domains\Customers',
        'App\Domains\Viewings',
        'App\Domains\Deals',
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('customers domain never depends on owners, viewings, deals, finance, notifications or reports')
    ->expect('App\Domains\Customers')
    ->not->toUse([
        'App\Domains\Owners',
        'App\Domains\Viewings',
        'App\Domains\Deals',
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('viewings domain never depends on owners, deals, finance, notifications or reports')
    ->expect('App\Domains\Viewings')
    ->not->toUse([
        'App\Domains\Owners',
        'App\Domains\Deals',
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('deals domain never depends on finance, notifications or reports')
    ->expect('App\Domains\Deals')
    ->not->toUse([
        'App\Domains\Finance',
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('finance domain never depends on notifications or reports')
    ->expect('App\Domains\Finance')
    ->not->toUse([
        'App\Domains\Notifications',
        'App\Domains\Reports',
    ]);

arch('reports and notifications domains remain decoupled')
    ->expect('App\Domains\Reports')
    ->not->toUse(['App\Domains\Notifications']);

arch('notifications domain does not depend on reports')
    ->expect('App\Domains\Notifications')
    ->not->toUse(['App\Domains\Reports']);

arch('domain DTOs are readonly')
    ->expect([
        'App\Domains\Users\Data',
        'App\Domains\Properties\Data',
        'App\Domains\Owners\Data',
        'App\Domains\Customers\Data',
        'App\Domains\Viewings\Data',
        'App\Domains\Deals\Data',
        'App\Domains\Finance\Data',
        'App\Domains\Reports\Data',
    ])
    ->toBeReadonly();

arch('domain enums are enums')
    ->expect([
        'App\Domains\Users\Enums',
        'App\Domains\Properties\Enums',
        'App\Domains\Owners\Enums',
        'App\Domains\Customers\Enums',
        'App\Domains\Viewings\Enums',
        'App\Domains\Deals\Enums',
        'App\Domains\Finance\Enums',
    ])
    ->toBeEnums();

arch('domain actions are final')
    ->expect([
        'App\Domains\Users\Actions',
        'App\Domains\Properties\Actions',
        'App\Domains\Owners\Actions',
        'App\Domains\Customers\Actions',
        'App\Domains\Viewings\Actions',
        'App\Domains\Deals\Actions',
        'App\Domains\Finance\Actions',
        'App\Domains\Reports\Actions',
        'App\Domains\Notifications\Actions',
    ])
    ->toBeFinal();

arch('filament, livewire, and api controllers do not use DB facade directly')
    ->expect(['App\Filament', 'App\Livewire', 'App\Http\Controllers\Api'])
    ->not->toUse(['Illuminate\Support\Facades\DB']);

arch('no debugging helpers in application code')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'die', 'exit'])
    ->not->toBeUsed();
