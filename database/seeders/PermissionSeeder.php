<?php

namespace Database\Seeders;

use App\Models\Role\Role;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'city-list',
            'city-create',
            'city-edit',
            'city-delete',
            'area-list',
            'area-create',
            'area-edit',
            'area-delete',
            'user-list',
            'user-create',
            'user-edit',
            'user-delete',
            'customer-list',
            'customer-create',
            'customer-edit',
            'customer-delete',
            'customer-orders',

            'customer-device-create',
            'customer-device-list',
            'department-list',
            'department-create',
            'department-edit',
            'department-delete',
            'classification-list',
            'classification-create',
            'classification-edit',
            'classification-delete',
            'classification-recharge-balance',
            'classification-withdraw',
            'customer-recharge-balance',

            'role-list',
            'role-create',
            'role-edit',
            'role-delete',
            'role-assign',
            'role-remove',
            'permission-list',
            'permission-edit',
            'service-list',
            'service-create',
            'service-edit',
            'service-delete',
            'subscription-subscribe',
            'subscription-change',
            'subscription-unsubscribe',

            'device-type-list',
            'device-type-create',
            'device-type-edit',
            'device-type-delete',

            'device-model-list',
            'device-model-create',
            'device-model-edit',
            'device-model-delete',

            'device-list',
            'device-create',
            'device-edit',
            'device-delete',

            'device-account-list',
            'device-account-assign',
            'device-account-status-update',
            'device-account-delete',
            'device-account-orders',
            'device-account-invoices',


            'invoice-list',
            'invoice-create',
            'invoice-edit',
            'invoice-delete',
            'invoice-pay',
            'payment-way-list',

            'transaction-list',

            'order-list',
            'order-create',
            'order-edit',
            'order-delete',
            'order-cancel',
            'order-terminate',
            'order-suspend',
            'order-activate',
            'order-installation',

            'warehouse-list',
            'warehouse-create',
            'warehouse-edit',
            'warehouse-delete',

            'add-discount',

            'reports-devices-stats',
            'reports-orders-stats',
            'reports-services-stats',

            'transactions-list-by-classification_id',
            'invoices-list-by-classification_id',

            'ticket-list',
            'ticket-create',
            'ticket-edit',
            'ticket-supervise',
            'ticket-category-list',
            'ticket-category-create',
            'ticket-category-edit',
            'ticket-category-delete',

            'invoices-export-excel',
            'transactions-export-excel',

            'dashboard-stats',

            'supplier-bills-list',
            'supplier-bills-create',
            'supplier-bills-edit',
            'supplier-bills-rollback',
            'supplier-bills-delete',

            'daily-settlement-list',
            'daily-settlement-create',
            'daily-settlement-mark-as-settled',

            'validate-account',
            'store-record',
            'daily-summary',

            'add-bills-attachment',
            'delete-bills-attachment',
            'invoices-import-excel',

            // Provider billing (st-helper port) — Spatie guard:api
            'provider-billing.view',
            'provider-billing.correct',
            'provider-billing.delete',
            'provider-billing.correct-full',
            'provider-billing.settle',
            'provider-billing.settle-day',
            'provider-billing.evidence.manage',
            'provider-billing.invoice-settings',
            'starlink-accounts.sensitive-fields.view',
            'provider-billing.evidence',
            'provider-billing.capturer-assign',
            'provider-billing.capture',
            'provider-billing.direct-capture',
            'starlink-operations.use',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name'       => $permission,
                'guard_name' => 'api',
            ]);
        }

        $adminRole = Role::firstOrCreate([
            'name'       => 'super-admin',
            'guard_name' => 'api',
        ]);
        $adminRole->syncPermissions(Permission::where('guard_name', 'api')->get());

        $employeeRole = Role::firstOrCreate([
            'name'       => 'employee',
            'guard_name' => 'api',
        ]);
        $employeeRole->syncPermissions([
            'city-list',
            'area-list',
            'customer-list',
            'customer-create',
            'customer-edit',
            'customer-orders',
            'classification-list',
            'classification-withdraw',

            'device-type-list',
            'device-model-list',

            'device-list',
            'device-account-list',
            'device-account-assign',
            'device-account-orders',
            'device-account-invoices',


            'invoice-list',
            'invoice-pay',
            'payment-way-list',
            'transaction-list',

            'order-list',
            'order-create',
            'order-cancel',
            'order-terminate',
            'order-suspend',
            'order-activate',
            'order-installation',

            'warehouse-list',

            'add-discount',

            'customer-device-create',
            'customer-device-list',

            'ticket-list',
            'ticket-create',
            'ticket-edit',

            'ticket-category-list',


            'invoices-export-excel',
            'transactions-export-excel',

            'dashboard-stats',

            'supplier-bills-list',
            'supplier-bills-create',
            'supplier-bills-edit',
            'supplier-bills-rollback',
            'supplier-bills-delete',

            'daily-settlement-list',
            'daily-settlement-create',
            'daily-settlement-mark-as-settled',

            'validate-account',
            'store-record',
            'daily-summary',

            'add-bills-attachment',
            'delete-bills-attachment',
            'invoices-import-excel'
        ]);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@starlink.com'],
            [
                'name'     => 'Super Admin',
                'username' => 'super_admin',
                'mobile'   => '0999999999',
                'status'   => 'active',
                'password' => bcrypt('password'),
            ]
        );
        $adminUser->syncRoles([$adminRole]);

        $employeeUser = User::firstOrCreate(
            ['email' => 'employee@starlink.com'],
            [
                'name'     => 'Employee User',
                'username' => 'employee_user',
                'mobile'   => '0988888888',
                'status'   => 'active',
                'password' => bcrypt('password'),
            ]
        );
        $employeeUser->syncRoles([$employeeRole]);

        Artisan::call('passport:client', [
            '--personal'       => true,
            '--name'           => 'Starlink Personal Access Client',
            '--provider'       => 'users',
            '--no-interaction' => true,
        ]);
    }
}
