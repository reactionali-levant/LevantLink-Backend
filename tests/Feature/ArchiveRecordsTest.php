<?php

namespace Tests\Feature;

use App\Models\Billing\Transaction;
use App\Models\Device\CustomerDevice;
use App\Models\User\Customer;
use Database\Factories\UserFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ArchiveRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_delete_archives_the_customer_and_preserves_payment_history(): void
    {
        $actor = UserFactory::new()->create(['password' => 'test-password']);
        $actor->givePermissionTo(Permission::findOrCreate('customer-delete', 'api'));
        $customer = $this->customer();
        $paymentWayId = DB::table('payment_ways')->insertGetId(['name' => '{"en":"Cash"}']);
        $transaction = Transaction::create([
            'customer_id' => $customer->id,
            'payment_way_id' => $paymentWayId,
            'amount' => '120.00',
        ]);

        $this->actingAs($actor, 'api')->deleteJson('/api/customers/'.$customer->id)->assertOk();

        $this->assertSoftDeleted($customer);
        $this->assertNull(Customer::find($customer->id));
        $this->assertSame($customer->id, $transaction->fresh()->customer->id);

        $this->expectException(QueryException::class);
        DB::table('customers')->where('id', $customer->id)->delete();
    }

    public function test_an_archived_draft_device_releases_its_serial_number(): void
    {
        $typeId = DB::table('device_types')->insertGetId(['name' => '{}']);
        $modelId = DB::table('device_models')->insertGetId(['name' => '{}', 'device_type_id' => $typeId]);
        $attributes = ['customer_id' => $this->customer()->id, 'device_model_id' => $modelId, 'serial_number' => 'TEST-SERIAL'];

        $draft = CustomerDevice::create($attributes);
        $draft->delete();
        $replacement = CustomerDevice::create($attributes);

        $this->assertSoftDeleted($draft);
        $this->assertSame('TEST-SERIAL', $draft->fresh()->serial_number);
        $this->assertSame($replacement->id, CustomerDevice::where('serial_number', 'TEST-SERIAL')->sole()->id);

        $this->expectException(QueryException::class);
        CustomerDevice::create($attributes);
    }

    public function test_the_migrated_schema_has_no_delete_cascades(): void
    {
        $this->assertNotEmpty(Schema::getForeignKeys('transactions'));
        foreach (Schema::getTableListing() as $table) {
            foreach (Schema::getForeignKeys($table) as $key) {
                $this->assertNotSame('cascade', strtolower($key['on_delete']), $table.' '.implode(', ', $key['columns']));
            }
        }
    }

    private function customer(): Customer
    {
        $cityId = DB::table('cities')->insertGetId(['name' => '{}', 'code' => 'TEST']);
        $areaId = DB::table('areas')->insertGetId(['city_id' => $cityId, 'name' => '{}']);

        return Customer::create(['area_id' => $areaId, 'full_name' => 'Test customer', 'type' => 'person']);
    }
}
