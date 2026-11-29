<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use App\Services\Invoice\GroupClassificationInvoicesService;
use Database\Factories\UserFactory;
use Database\Seeders\InvoiceStatusSeeder;
use Database\Seeders\InvoiceTypeSeeder;
use Database\Seeders\OrderStatusSeeder;
use Database\Seeders\OrderTypeSeeder;
use Database\Seeders\PaymentWaySeeder;
use Database\Seeders\SystemServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ClassificationAgencyStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_requires_a_choice_and_only_accepts_records_matching_its_structure(): void
    {
        $this->authorizeAgencyRequests();
        $root = Classification::create(['name' => ['ar' => 'التصنيف', 'en' => 'Classification']]);
        $url = '/api/classifications/'.$root->id;
        $child = ['name' => ['ar' => 'الجهة', 'en' => 'Agency'], 'parent_id' => $root->id];
        $agency = $this->agencyRegistration($root->id);

        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.agency_structure', null)
            ->assertJsonPath('data.name.en', 'Classification')
            ->assertJsonPath('data.agencies_count', 0);
        $this->putJson($url, ['name' => ['ar' => 'التصنيف الجديد']])->assertOk();
        $this->getJson($url)->assertJsonPath('data.name.ar', 'التصنيف الجديد')
            ->assertJsonPath('data.name.en', 'Classification');
        $this->postJson('/api/classifications', $child)->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->postJson('/api/customers/new-registration', $agency)->assertUnprocessable()->assertJsonValidationErrors('classification_id');

        $this->putJson($url, ['agency_structure' => 'nested'])->assertOk();
        $this->getJson($url)->assertJsonPath('data.agency_structure', 'nested');
        $this->postJson('/api/customers/new-registration', $agency)->assertUnprocessable()->assertJsonValidationErrors('classification_id');
        $this->putJson($url, ['agency_structure' => 'direct'])->assertOk();
        $this->postJson('/api/classifications', $child)->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $agencyId = $this->postJson('/api/customers/new-registration', $agency)->assertCreated()->json('data.customer.id');

        $this->getJson($url.'/agencies')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $agencyId);
        $this->getJson('/api/customers/'.$agencyId)->assertOk()
            ->assertJsonPath('data.classification.id', $root->id);
        $this->putJson($url, ['agency_structure' => 'nested'])->assertUnprocessable()->assertJsonValidationErrors('agency_structure');
    }

    public function test_sub_agency_has_both_classifications_and_cannot_be_reassigned(): void
    {
        $this->authorizeAgencyRequests();
        $root = Classification::create(['name' => ['ar' => 'التصنيف'], 'agency_structure' => 'nested']);
        $childId = $this->postJson('/api/classifications', [
            'name' => ['ar' => 'الجهة'],
            'parent_id' => $root->id,
        ])->assertCreated()->json('data.id');
        $registration = $this->agencyRegistration($childId);
        $agencyId = $this->postJson('/api/customers/new-registration', $registration)->assertCreated()->json('data.customer.id');

        Customer::create([
            'full_name' => 'Company',
            'area_id' => $registration['area_id'],
            'classification_id' => $childId,
            'type' => 'company',
        ]);

        $this->getJson('/api/customers')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.full_name', 'Company');
        $this->getJson('/api/classifications/'.$childId.'/agencies')->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $agencyId);
        $url = '/api/customers/'.$agencyId;
        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.classification.id', $childId)
            ->assertJsonPath('data.classification.parent.id', $root->id);
        $this->putJson($url, ['classification_id' => $root->id])
            ->assertUnprocessable()->assertJsonValidationErrors('classification_id');
        $this->putJson($url, ['type' => 'company'])->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->putJson($url, ['full_name' => 'Renamed agency', 'email' => null, 'mobile' => null])->assertOk();
        $this->assertDatabaseHas('customers', ['id' => $agencyId, 'classification_id' => $childId, 'full_name' => 'Renamed agency']);
        $this->putJson('/api/classifications/'.$root->id, ['agency_structure' => 'direct'])
            ->assertUnprocessable()->assertJsonValidationErrors('agency_structure');
    }

    public function test_classification_orders_and_invoices_are_scoped_to_eligible_agencies(): void
    {
        $this->authorizeAgencyRequests();
        $this->seed([
            InvoiceStatusSeeder::class, InvoiceTypeSeeder::class, OrderStatusSeeder::class,
            OrderTypeSeeder::class, SystemServiceSeeder::class,
        ]);

        $direct = Classification::create(['name' => ['en' => 'Direct'], 'agency_structure' => 'direct']);
        $nested = Classification::create(['name' => ['en' => 'Nested'], 'agency_structure' => 'nested']);
        $empty = Classification::create(['name' => ['en' => 'Empty']]);
        $branch = Classification::create(['name' => ['en' => 'Branch'], 'parent_id' => $nested->id]);
        $sibling = Classification::create(['name' => ['en' => 'Sibling'], 'parent_id' => $nested->id]);
        $registration = $this->agencyRegistration($direct->id);
        unset($registration['device']);
        $directAgency = Customer::create(array_replace($registration, ['full_name' => 'Direct agency']));
        $subAgency = Customer::create(array_replace($registration, ['classification_id' => $branch->id, 'full_name' => 'Branch agency']));
        $siblingAgency = Customer::create(array_replace($registration, ['classification_id' => $sibling->id, 'full_name' => 'Sibling agency']));
        $company = Customer::create(array_replace($registration, ['classification_id' => $branch->id, 'type' => 'company']));

        $deviceType = DB::table('device_types')->insertGetId(['name' => '{}']);
        $deviceModel = DB::table('device_models')->insertGetId(['name' => '{}', 'device_type_id' => $deviceType]);
        $warehouse = DB::table('warehouses')->insertGetId(['name' => '{}', 'area_id' => $registration['area_id']]);
        $purchase = [
            'warehouse_id' => $warehouse,
            'purchases' => [['device_model_id' => $deviceModel, 'quantity' => 1]],
        ];
        $addDevice = ['device_model_id' => $deviceModel, 'serial_number' => 'CLASSIFICATION-ORDER'];
        $purchaseUrl = '/api/orders/create-purchase-order';
        $addDeviceUrl = '/api/orders/add-device-order';

        $this->postJson($purchaseUrl, $purchase + ['classification_id' => $nested->id, 'customer_id' => $directAgency->id])
            ->assertUnprocessable();
        $this->postJson($addDeviceUrl, $addDevice + ['classification_id' => $nested->id, 'customer_id' => $company->id])
            ->assertUnprocessable();
        $this->postJson($purchaseUrl, $purchase + ['classification_id' => $nested->id, 'customer_id' => $subAgency->id])
            ->assertCreated()->assertJsonPath('data.customer.id', $subAgency->id);
        $this->postJson($addDeviceUrl, $addDevice + ['classification_id' => $nested->id, 'customer_id' => $siblingAgency->id])
            ->assertCreated()->assertJsonPath('data.customer.id', $siblingAgency->id);
        $this->postJson($purchaseUrl, $purchase + ['classification_id' => $direct->id, 'customer_id' => $directAgency->id])
            ->assertCreated();
        $this->postJson($purchaseUrl, $purchase + ['customer_id' => $company->id])->assertCreated();

        $nestedUrl = '/api/classifications/'.$nested->id;
        $this->getJson($nestedUrl.'/agency-invoices')->assertForbidden();
        auth('api')->user()->givePermissionTo(Permission::findOrCreate('invoice-list', 'api'));
        $this->getJson($nestedUrl.'/agency-invoices?per_page=1&page=2')->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.agency.name', 'Branch agency')
            ->assertJsonPath('data.0.agency.branch_name.en', 'Branch');
        $this->getJson('/api/classifications/'.$direct->id.'/agency-invoices')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.agency.name', 'Direct agency')
            ->assertJsonPath('data.0.agency.branch_name', null);
        $this->getJson('/api/classifications/'.$empty->id.'/agency-invoices')->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson($nestedUrl)->assertOk()->assertJsonPath('data.order_agencies_count', 2);
        $this->getJson($nestedUrl.'/order-agencies')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Branch agency')->assertJsonPath('data.0.parent_name.en', 'Branch');
        $this->getJson($nestedUrl.'/orders?per_page=1&page=2')->assertOk()->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.customer.id', $subAgency->id);
        $this->getJson('/api/classifications/'.$branch->id.'/orders')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.customer.id', $subAgency->id);
        $this->getJson('/api/classifications/'.$direct->id.'/orders')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.customer.id', $directAgency->id);
        $this->getJson('/api/classifications/'.$empty->id.'/order-agencies')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_classified_order_invoice_can_be_paid_as_a_child_of_a_consolidated_invoice(): void
    {
        $this->authorizeAgencyRequests();
        foreach (['invoice-list', 'invoice-pay'] as $permission) {
            auth('api')->user()->givePermissionTo(Permission::findOrCreate($permission, 'api'));
        }
        $this->seed([InvoiceStatusSeeder::class, InvoiceTypeSeeder::class, PaymentWaySeeder::class]);

        $classification = Classification::create([
            'name' => ['en' => 'Government'],
            'agency_structure' => 'direct',
            'balance' => 100,
        ]);
        $registration = $this->agencyRegistration($classification->id);
        unset($registration['device']);
        $agency = Customer::create($registration);
        $orderInvoice = Invoice::create([
            'customer_id' => $agency->id,
            'classification_id' => $classification->id,
            'invoice_type_id' => InvoiceTypeEnum::ORDER_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
            'total' => 40,
            'due_at' => today(),
        ]);

        $this->app->make(GroupClassificationInvoicesService::class)->handle(today());
        $orderInvoice->refresh();
        $parent = $orderInvoice->parent;
        $this->assertNotNull($parent);
        $this->assertSame('40.00', $parent->total);

        $this->getJson('/api/classifications/'.$classification->id.'/invoices')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $parent->id);
        $this->getJson('/api/classifications/'.$classification->id.'/agency-invoices')->assertOk()
            ->assertJsonPath('data.0.id', $orderInvoice->id);
        $this->postJson('/api/invoices/'.$parent->id.'/pay', ['payment_way_id' => 1])->assertUnprocessable();
        $this->postJson('/api/invoices/'.$orderInvoice->id.'/pay', ['payment_way_id' => 1])->assertOk();

        $this->assertSame($parent->id, $orderInvoice->refresh()->parent_id);
        $this->assertSame($classification->id, $orderInvoice->classification_id);
        $this->assertSame(InvoiceStatusEnum::PAID->id(), $orderInvoice->invoice_status_id);
        $this->assertSame(InvoiceStatusEnum::PAID->id(), $parent->refresh()->invoice_status_id);
        $this->assertEquals(60, $classification->refresh()->balance);
    }

    public function test_migration_preserves_existing_hierarchies_and_leaves_empty_roots_unconfigured(): void
    {
        $migration = require database_path('migrations/2026_11_21_000000_add_agency_structure_to_classifications.php');
        $migration->down();

        $direct = Classification::create(['name' => ['ar' => 'مباشر']]);
        $nested = Classification::create(['name' => ['ar' => 'متفرع']]);
        $empty = Classification::create(['name' => ['ar' => 'فارغ']]);
        $child = Classification::create(['name' => ['ar' => 'جهة تابعة'], 'parent_id' => $nested->id]);
        $registration = $this->agencyRegistration($direct->id);
        unset($registration['device']);
        Customer::create($registration);

        $migration->up();

        $this->assertSame('direct', $direct->refresh()->agency_structure);
        $this->assertSame('nested', $nested->refresh()->agency_structure);
        $this->assertNull($empty->refresh()->agency_structure);
        $this->assertNull($child->refresh()->agency_structure);
    }

    private function authorizeAgencyRequests(): void
    {
        $user = UserFactory::new()->create(['password' => 'test-password']);
        foreach (['classification-list', 'classification-edit', 'classification-create', 'customer-create', 'customer-list', 'customer-edit', 'order-list', 'order-create'] as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'api'));
        }
        $this->actingAs($user, 'api');
    }

    private function agencyRegistration(int $classificationId): array
    {
        $city = DB::table('cities')->insertGetId(['name' => '{}', 'code' => 'TEST']);
        $area = DB::table('areas')->insertGetId(['city_id' => $city, 'name' => '{}']);

        return [
            'full_name' => 'Government agency',
            'area_id' => $area,
            'type' => 'government_agency',
            'classification_id' => $classificationId,
            'device' => 'without_device',
        ];
    }
}
