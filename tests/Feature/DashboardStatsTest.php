<?php

namespace Tests\Feature;

use App\Enums\CustomerTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Enums\OrderStatusEnum;
use App\Enums\StaticOrderTypeEnum;
use App\Models\Order\Order;
use Database\Factories\UserFactory;
use Database\Seeders\InvoiceStatusSeeder;
use Database\Seeders\InvoiceTypeSeeder;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\OrderTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_return_empty_database_counts_instead_of_placeholder_values(): void
    {
        $actor = UserFactory::new()->create(['password' => 'test-password']);
        $actor->givePermissionTo(
            Permission::findOrCreate('reports-devices-stats', 'api'),
            Permission::findOrCreate('reports-orders-stats', 'api'),
            Permission::findOrCreate('reports-services-stats', 'api'),
        );
        $this->actingAs($actor, 'api');

        $this->getJson('/api/reports/devices-stats')
            ->assertOk()
            ->assertJsonPath('data.*.value', [0, 0, 0, 0]);
        $this->getJson('/api/reports/orders-stats')
            ->assertOk()
            ->assertJsonPath('data.activation_orders.*.count', array_fill(0, 7, 0))
            ->assertJsonPath('data.termination_orders.*.count', array_fill(0, 7, 0));
        $this->getJson('/api/reports/services-stats')
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.results', []);
    }

    public function test_dashboard_totals_and_weekly_sales_use_database_records(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 24)->setTime(12, 0));
        $this->seed([OrderTypeSeeder::class, OrderStatusSeeder::class, InvoiceTypeSeeder::class, InvoiceStatusSeeder::class]);
        $actor = UserFactory::new()->create(['password' => 'test-password']);
        $actor->givePermissionTo(Permission::findOrCreate('dashboard-stats', 'api'));
        $this->actingAs($actor, 'api');

        $cityId = DB::table('cities')->insertGetId(['name' => '{}', 'code' => 'TEST']);
        $areaId = DB::table('areas')->insertGetId(['city_id' => $cityId, 'name' => '{}']);
        $typeId = DB::table('device_types')->insertGetId(['name' => '{}']);
        $modelId = DB::table('device_models')->insertGetId(['name' => '{}', 'device_type_id' => $typeId]);
        $customers = [];
        foreach (CustomerTypeEnum::cases() as $type) {
            $customers[$type->value] = DB::table('customers')->insertGetId([
                'area_id' => $areaId,
                'full_name' => $type->value,
                'type' => $type->value,
            ]);
        }

        $person = $customers[CustomerTypeEnum::PERSON->value];
        $company = $customers[CustomerTypeEnum::COMPANY->value];
        $government = $customers[CustomerTypeEnum::GOVERNMENT_AGENCY->value];
        $completed = OrderStatusEnum::COMPLETED;

        $currentOrder = $this->createPurchase($person, $modelId, $completed, [2, 3], '2026-11-24 11:00:00');
        DB::table('order_logs')->insert([
            'order_id' => $currentOrder,
            'old_status_id' => OrderStatusEnum::CHECK_PAYMENT->value,
            'new_status_id' => $completed->value,
            'created_by_id' => $actor->id,
            'created_at' => '2026-11-18 00:00:00',
        ]);
        $this->createPurchase($company, $modelId, $completed, [4], '2026-11-24 10:00:00');
        $this->createPurchase($government, $modelId, $completed, [1], '2026-11-24 11:00:00');
        $previousOrder = $this->createPurchase($person, $modelId, $completed, [5], '2026-11-17 23:59:59');
        $this->createPurchase($company, $modelId, OrderStatusEnum::PENDING, [100], '2026-11-24 10:00:00');
        $this->createPurchase($company, $modelId, OrderStatusEnum::CANCELLED, [100], '2026-11-24 10:00:00');

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.cards.total_orders', 6)
            ->assertJsonPath('data.cards.total_customers', 3)
            ->assertJsonPath('data.cards.total_government_agencies', 1)
            ->assertJsonPath('data.device_sales.total_weekly_sales', 10)
            ->assertJsonPath('data.device_sales.growth_percentage', 100)
            ->assertJsonPath('data.device_sales.chart.labels', ['11/18', '11/19', '11/20', '11/21', '11/22', '11/23', '11/24'])
            ->assertJsonPath('data.device_sales.chart.series.individuals', [5, 0, 0, 0, 0, 0, 0])
            ->assertJsonPath('data.device_sales.chart.series.companies', [0, 0, 0, 0, 0, 0, 4])
            ->assertJsonPath('data.device_sales.chart.series.government', [0, 0, 0, 0, 0, 0, 1]);

        Order::findOrFail($previousOrder)->delete();

        $this->getJson('/api/dashboard/stats')
            ->assertOk()
            ->assertJsonPath('data.device_sales.growth_percentage', null);
    }

    private function createPurchase(int $customerId, int $modelId, OrderStatusEnum $status, array $quantities, string $updatedAt): int
    {
        $invoiceId = DB::table('invoices')->insertGetId([
            'customer_id' => $customerId,
            'invoice_type_id' => InvoiceTypeEnum::ORDER_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::PAID->id(),
            'total' => 0,
            'due_at' => '2026-11-11',
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'customer_id' => $customerId,
            'invoice_id' => $invoiceId,
            'order_type_id' => StaticOrderTypeEnum::PURCHASE->value,
            'status_id' => $status->value,
            'created_at' => '2026-11-11 00:00:00',
            'updated_at' => $updatedAt,
        ]);
        foreach ($quantities as $quantity) {
            DB::table('order_purchases')->insert([
                'order_id' => $orderId,
                'device_model_id' => $modelId,
                'quantity' => $quantity,
            ]);
        }

        return $orderId;
    }
}
