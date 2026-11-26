<?php

namespace App\Domains\Users\Enums;

enum PermissionName: string
{
    case UsersViewAny = 'users.view_any';
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersSuspend = 'users.suspend';

    case PropertiesViewAny = 'properties.view_any';
    case PropertiesCreate = 'properties.create';
    case PropertiesUpdate = 'properties.update';
    case PropertiesApprove = 'properties.approve';
    case PropertiesVerify = 'properties.verify';
    case ListingsManage = 'listings.manage';

    case OwnersViewAny = 'owners.view_any';
    case OwnersManage = 'owners.manage';
    case BrokersManage = 'brokers.manage';

    case CustomersViewAny = 'customers.view_any';
    case CustomersManage = 'customers.manage';
    case CustomersRevealPhone = 'customers.reveal_phone';

    case ViewingsViewAny = 'viewings.view_any';
    case ViewingsManage = 'viewings.manage';

    case DealsViewAny = 'deals.view_any';
    case DealsManage = 'deals.manage';
    case ReservationsManage = 'reservations.manage';

    case FinanceViewAny = 'finance.view_any';
    case FinanceManage = 'finance.manage';

    case ReportsViewOperational = 'reports.view_operational';
    case ReportsViewFinancial = 'reports.view_financial';
    case ReportsViewOwn = 'reports.view_own';

    case RecordsExport = 'records.export';
    case ActivityLogsView = 'activity_logs.view';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }
}
