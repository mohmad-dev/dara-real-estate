<?php

namespace Database\Seeders;

use App\Domains\Users\Enums\PermissionName as P;
use App\Domains\Users\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (P::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach ($this->matrix() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions(
                array_map(static fn (P $permission): string => $permission->value, $permissions),
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array<string, list<P>>
     */
    private function matrix(): array
    {
        return [
            UserRole::Admin->value => P::cases(),
            UserRole::Manager->value => [
                P::UsersViewAny, P::UsersView,
                P::PropertiesViewAny, P::PropertiesCreate, P::PropertiesUpdate, P::PropertiesApprove, P::PropertiesVerify,
                P::ListingsManage,
                P::OwnersViewAny, P::OwnersManage, P::BrokersManage,
                P::CustomersViewAny, P::CustomersManage, P::CustomersRevealPhone,
                P::ViewingsViewAny, P::ViewingsManage,
                P::DealsViewAny, P::DealsManage, P::ReservationsManage,
                P::FinanceViewAny,
                P::ReportsViewOperational, P::ReportsViewOwn,
                P::RecordsExport,
            ],
            UserRole::Finance->value => [
                P::PropertiesViewAny,
                P::OwnersViewAny,
                P::DealsViewAny,
                P::FinanceViewAny, P::FinanceManage,
                P::ReportsViewFinancial,
                P::RecordsExport,
            ],
            UserRole::Agent->value => [
                P::PropertiesViewAny, P::PropertiesCreate, P::PropertiesUpdate,
                P::OwnersViewAny,
                P::CustomersViewAny, P::CustomersManage,
                P::ViewingsViewAny, P::ViewingsManage,
                P::DealsViewAny,
                P::ReportsViewOwn,
            ],
        ];
    }
}
