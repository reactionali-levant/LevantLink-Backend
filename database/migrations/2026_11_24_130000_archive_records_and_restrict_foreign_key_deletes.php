<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ARCHIVABLE_TABLES = [
        'areas', 'cities', 'customer_devices', 'customers', 'device_accounts', 'invoices',
        'orders', 'payment_ways', 'provider_billing_invoice_batches', 'supplier_daily_settlements',
        'ticket_categories', 'ticket_sub_categories', 'tickets', 'transactions', 'users', 'warehouses',
    ];

    private const FOREIGN_KEYS = [
        'areas' => ['city_id' => 'cities'],
        'billing_account_reservations' => ['device_account_id' => 'device_accounts'],
        'customer_devices' => ['customer_id' => 'customers', 'device_model_id' => 'device_models', 'order_id' => 'orders'],
        'customers' => ['area_id' => 'areas'],
        'device_account_services' => ['device_account_id' => 'device_accounts', 'subscription_id' => 'services'],
        'device_accounts' => ['customer_id' => 'customers', 'customer_device_id' => 'customer_devices'],
        'device_models' => ['device_type_id' => 'device_types'],
        'devices' => ['created_by_id' => 'users', 'device_model_id' => 'device_models', 'warehouse_id' => 'warehouses'],
        'invoice_items' => ['invoice_id' => 'invoices', 'device_model_id' => 'device_models'],
        'order_logs' => ['order_id' => 'orders'],
        'order_purchases' => ['order_id' => 'orders', 'device_model_id' => 'device_models'],
        'order_updates' => ['order_id' => 'orders'],
        'orders' => ['customer_id' => 'customers', 'warehouse_id' => 'warehouses', 'customer_device_id' => 'customer_devices'],
        'pairing_codes' => ['user_id' => 'users'],
        'provider_billing_capturers' => ['user_id' => 'users'],
        'provider_billing_entry_invoices' => ['provider_billing_entry_id' => 'provider_billing_entries'],
        'provider_billing_invoice_batch_items' => ['batch_id' => 'provider_billing_invoice_batches'],
        'supplier_bill_attachments' => ['daily_settlement_id' => 'supplier_daily_settlements', 'supplier_bill_id' => 'supplier_bills'],
        'supplier_bill_audit_logs' => ['supplier_bill_id' => 'supplier_bills'],
        'supplier_bills' => ['supplier_id' => 'suppliers'],
        'supplier_daily_settlements' => ['supplier_id' => 'suppliers'],
        'ticket_categories' => ['department_id' => 'departments'],
        'ticket_events' => ['ticket_id' => 'tickets'],
        'ticket_sub_categories' => ['category_id' => 'ticket_categories'],
        'ticket_subscribers' => ['ticket_id' => 'tickets', 'user_id' => 'users'],
        'tickets' => [
            'customer_id' => 'customers',
            'owner_id' => 'users',
            'category_id' => 'ticket_categories',
            'sub_category_id' => 'ticket_sub_categories',
            'department_id' => 'departments',
        ],
        'transactions' => ['customer_id' => 'customers', 'payment_way_id' => 'payment_ways'],
        'warehouses' => ['area_id' => 'areas'],
    ];

    public function up(): void
    {
        foreach (self::ARCHIVABLE_TABLES as $table) {
            if (! Schema::hasColumn($table, 'deleted_at')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->softDeletes());
            }
        }

        $this->changeDeleteRules('restrict');

        // Cancelled orders archive draft devices. Their serial numbers must remain available for new orders.
        if (! Schema::hasColumn('customer_devices', 'active_serial_number')) {
            Schema::table('customer_devices', function (Blueprint $table): void {
                $table->string('active_serial_number')->virtualAs('CASE WHEN deleted_at IS NULL THEN serial_number END');
            });
        }
        if (! Schema::hasIndex('customer_devices', ['active_serial_number'], 'unique')) {
            Schema::table('customer_devices', fn (Blueprint $table) => $table->unique('active_serial_number'));
        }
        if (Schema::hasIndex('customer_devices', ['serial_number'], 'unique')) {
            Schema::table('customer_devices', fn (Blueprint $table) => $table->dropUnique(['serial_number']));
        }
    }

    public function down(): void
    {
        foreach (self::ARCHIVABLE_TABLES as $table) {
            if (DB::table($table)->whereNotNull('deleted_at')->exists()) {
                throw new LogicException("Rolling back would reactivate archived records in {$table}.");
            }
        }

        Schema::table('customer_devices', fn (Blueprint $table) => $table->unique('serial_number'));
        Schema::table('customer_devices', function (Blueprint $table): void {
            $table->dropUnique(['active_serial_number']);
            $table->dropColumn('active_serial_number');
        });

        $this->changeDeleteRules('cascade');

        foreach (self::ARCHIVABLE_TABLES as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropSoftDeletes());
        }
    }

    private function changeDeleteRules(string $deleteRule): void
    {
        $names = config('permission.table_names');
        $role = config('permission.column_names.role_pivot_key') ?: 'role_id';
        $permission = config('permission.column_names.permission_pivot_key') ?: 'permission_id';
        $foreignKeys = self::FOREIGN_KEYS + [
            $names['model_has_permissions'] => [$permission => $names['permissions']],
            $names['model_has_roles'] => [$role => $names['roles']],
            $names['role_has_permissions'] => [$permission => $names['permissions'], $role => $names['roles']],
        ];
        $sqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        foreach ($foreignKeys as $table => $references) {
            $existing = collect(Schema::getForeignKeys($table))->keyBy(fn (array $key) => implode(',', $key['columns']));

            Schema::table($table, function (Blueprint $blueprint) use ($references, $existing, $sqlite, $deleteRule): void {
                foreach ($references as $column => $parent) {
                    $key = $existing->get($column);
                    if ($key && $key['on_delete'] === $deleteRule) {
                        continue;
                    }

                    $name = $key['name'] ?? ($column === 'provider_billing_entry_id' ? 'pbei_entry_foreign' : null);
                    if ($key) {
                        $blueprint->dropForeign($sqlite ? [$column] : $name);
                    }

                    $blueprint->foreign($column, $name)->references('id')->on($parent)->onDelete($deleteRule);
                }
            });
        }
    }
};
