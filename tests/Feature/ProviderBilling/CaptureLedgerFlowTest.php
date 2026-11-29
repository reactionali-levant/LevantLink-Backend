<?php

declare(strict_types=1);

namespace Tests\Feature\ProviderBilling;

use App\Models\ProviderBilling\ProviderBillingCapturer;
use App\Models\ProviderBilling\ProviderBillingEntry;
use App\Enums\InvoiceStatusEnum;
use App\Enums\InvoiceTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Device\DeviceAccount;
use App\Models\Invoice\Invoice;
use App\Models\Service\Service;
use App\Platform\Auth\Services\PlatformPermissionService;
use App\Services\Invoice\InvoiceService;
use App\Platform\Tokens\Services\PairingService;
use Database\Factories\UserFactory;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

final class CaptureLedgerFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaying_an_extension_capture_writes_one_finance_ledger_entry(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-11-17 22:30:00', 'UTC'));
        $user = UserFactory::new()->create(['password' => 'test-password']);
        $user->givePermissionTo(Permission::findOrCreate('provider-billing.capture', 'api'));
        ProviderBillingCapturer::query()->create([
            'user_id' => $user->id,
            'billing_account' => 'bg.6',
            'is_active' => true,
        ]);
        $pairing = app(PairingService::class);
        $token = $pairing->exchange($pairing->start($user)['code'], 'Billing extension', null);
        $payload = [
            'submission_uuid' => (string) Str::uuid(),
            'acc' => 'ACC-1234567',
            'provider_billing_email' => 'bg.6@example.test',
            'amount_usd' => '115',
            'due_date' => now()->format('Y-m-06'),
        ];

        $this->withToken($token->plainTextToken);
        $path = '/api/starlink/provider-billing/entries';
        $first = $this->postJson($path, $payload)->assertCreated();
        $this->postJson($path, $payload)->assertOk()->assertExactJson($first->json());

        $this->assertDatabaseCount('provider_billing_entries', 1);
        $this->actingAs($user, 'api')
            ->getJson('/api/accounts/provider-billing/entries?month='.$first->json('billing_month'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $day = ProviderBillingEntry::query()->sole()->paid_on->toDateString();
        $base = '/api/accounts/provider-billing';
        $this->getJson($base.'/daily/entries?'.http_build_query([
            'date' => $day,
            'billing_account' => 'bg.6',
            'amount_usd' => '115.00',
        ]))->assertOk()->assertJsonPath('meta.total', 1);

        $user->givePermissionTo(Permission::findOrCreate('provider-billing.settle-day', 'api'));
        $this->postJson($base.'/days/'.$day.'/settlement')->assertOk();
        $this->getJson($base.'/daily?date='.$day)->assertOk()->assertJsonPath('settled', true);

        $user->givePermissionTo(Permission::findOrCreate('provider-billing.view', 'api'));
        Storage::fake('classification_invoices');
        $this->postJson($base.'/invoices')->assertUnprocessable()
            ->assertJsonPath('code', 'invoice_population_incomplete');
        $this->assertDatabaseCount('provider_billing_invoice_batches', 0);
        $this->assertSame([], Storage::disk('classification_invoices')->allFiles());

        $older = ProviderBillingEntry::query()->sole()->replicate();
        $older->forceFill([
            'public_id' => (string) Str::ulid(),
            'submission_uuid' => (string) Str::uuid(),
            'paid_on' => '2026-11-17',
        ])->save();

        $this->getJson($base.'/entries')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.provider_paid_on', '2026-11-18');
        $this->getJson($base.'/summary')->assertOk()
            ->assertJsonPath('entry_count', 1)
            ->assertJsonPath('days.0.date', '2026-11-18');
        $this->getJson($base.'/entries?date=2026-11-17')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.provider_paid_on', '2026-11-17');
        $this->getJson($base.'/entries?date=2026-02-30')->assertUnprocessable();
    }

    public function test_monthly_zip_uses_saved_customer_subscription_line_for_the_billing_cycle(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('The PHP zip extension is required.');
        }

        $this->travelTo(now()->setDate(2026, 11, 18)->setTime(12, 0));
        $user = UserFactory::new()->create(['password' => 'test-password']);
        $user->givePermissionTo(Permission::findOrCreate('provider-billing.view', 'api'));
        [$account, $service] = $this->subscriptionAccount();
        $classification = Classification::query()->create(['name' => ['ar' => 'التصنيف التجريبي', 'en' => 'Test classification']]);
        $account->customer()->update(['classification_id' => $classification->id]);
        $account->update(['alameen_code' => '00990001']);
        $invoice = $this->monthlyInvoice($account, $service, InvoiceStatusEnum::PENDING, '2026-10-06');
        $this->monthlyInvoice($account, $service, InvoiceStatusEnum::PAID, '2026-11-06', '90.00');

        ProviderBillingEntry::query()->forceCreate([
            'public_id' => (string) Str::ulid(), 'submission_uuid' => (string) Str::uuid(),
            'device_account_id' => $account->id, 'acc_snapshot' => 'ACC-1234567', 'billing_account' => 'bg.6',
            'amount_usd' => '80.00', 'billing_month' => '2026-11', 'due_date' => '2026-11-06',
            'billing_period_month' => '2026-10', 'billing_due_date' => '2026-10-06',
            'paid_on' => '2026-11-06', 'match_state' => ProviderBillingEntry::MATCHED,
            'recorded_by_user_id' => $user->id, 'recorded_at' => now(),
        ]);

        Storage::fake('classification_invoices');
        $path = '/api/accounts/provider-billing/invoices';
        $entriesPath = '/api/accounts/provider-billing/entries?date=2026-11-06';
        $this->actingAs($user, 'api')->getJson($entriesPath)
            ->assertOk()->assertJsonPath('data.0.ameen_code', null);
        $user->givePermissionTo(Permission::findOrCreate(PlatformPermissionService::ACCOUNTS_SENSITIVE_VIEW, 'api'));
        $this->getJson($entriesPath)->assertOk()->assertJsonPath('data.0.ameen_code', '00990001');

        $this->actingAs($user, 'api')->postJson($path)
            ->assertOk()->assertJsonPath('total_customer_due_usd', '120.25');
        $this->assertDatabaseHas('provider_billing_invoice_batch_items', [
            'customer_invoice_item_id' => $invoice->items()->sole()->id,
            'customer_due_usd' => '120.25',
            'classification_id' => $classification->id,
            'supplier_baseline_minor' => null,
            'pricing_policy' => 'customer_invoice_v1',
        ]);

        $user->givePermissionTo(Permission::findOrCreate('service-edit', 'api'));
        $this->putJson('/api/services/'.$service->id, ['price' => 175, 'update_pending_invoices' => true])->assertOk();
        $this->assertSame('175.00', $invoice->items()->sole()->price);
        $this->postJson($path)->assertOk()->assertJsonPath('total_customer_due_usd', '120.25');
        $this->assertDatabaseCount('provider_billing_invoice_batches', 1);
        $this->assertCount(1, Storage::disk('classification_invoices')->allFiles());
    }

    public function test_subscription_price_update_only_reprices_pending_invoices_when_requested(): void
    {
        $user = UserFactory::new()->create(['password' => 'test-password']);
        $user->givePermissionTo(Permission::findOrCreate('service-edit', 'api'));
        [$account, $service] = $this->subscriptionAccount();
        $pending = $this->monthlyInvoice($account, $service, InvoiceStatusEnum::PENDING, '2026-11-06');
        $paid = $this->monthlyInvoice($account, $service, InvoiceStatusEnum::PAID, '2026-10-06');
        $due = $this->monthlyInvoice($account, $service, InvoiceStatusEnum::DUE, '2026-09-06');
        $pending->forceFill(['discount_type' => 'percentage', 'discount' => 10])->save();
        $group = Invoice::query()->create([
            'invoice_type_id' => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => InvoiceStatusEnum::DUE->id(),
            'due_at' => '2026-11-06',
            'total' => (float) $pending->total + (float) $due->total,
        ]);
        $group->items()->create(['service_id' => $service->id, 'quantity' => 2, 'price' => '120.25']);
        Invoice::query()->whereKey([$pending->id, $due->id])->update(['parent_id' => $group->id]);

        $path = '/api/services/'.$service->id;
        $this->actingAs($user, 'api')->putJson($path, ['price' => 150, 'update_pending_invoices' => false])->assertOk();
        $this->assertSame('120.25', $pending->items()->sole()->price);
        $this->assertSame('150.00', $service->fresh()->price);

        $this->putJson($path, ['price' => 150, 'update_pending_invoices' => true])->assertOk();
        $this->assertSame('150.00', $pending->items()->sole()->price);
        $this->assertSame('135.00', $pending->fresh()->total);
        $this->assertSame('120.25', $paid->items()->sole()->price);
        $this->assertSame('120.25', $due->items()->sole()->price);
        $this->assertSame('255.25', $group->fresh()->total);
        $this->assertSame(['120.25', '150.00'], $group->items()->orderBy('price')->get()->pluck('price')->all());

        $pending->update(['invoice_status_id' => InvoiceStatusEnum::PAID->id()]);
        $new = app(InvoiceService::class)->createMonthlyInvoice($account, '2026-12-06');
        $this->assertSame('150.00', $new->items()->sole()->price);
    }

    private function subscriptionAccount(): array
    {
        DB::table('invoice_types')->insert(['id' => InvoiceTypeEnum::MONTHLY_INVOICE->id(), 'name' => 'monthly_invoice']);
        foreach (InvoiceStatusEnum::cases() as $status) {
            DB::table('invoice_statuses')->insert(['id' => $status->id(), 'name' => $status->value]);
        }
        $account = DeviceAccount::query()->findOrFail($this->deviceAccount());
        $service = Service::query()->create([
            'name' => ['ar' => 'Test subscription'], 'type' => 'subscription', 'price' => '120.25',
        ]);
        $account->deviceAccountServices()->create(['subscription_id' => $service->id, 'is_base_service' => true]);

        return [$account, $service];
    }

    private function monthlyInvoice(DeviceAccount $account, Service $service, InvoiceStatusEnum $status, string $dueAt, string $price = '120.25'): Invoice
    {
        $invoice = Invoice::query()->create([
            'customer_id' => $account->customer_id, 'device_account_id' => $account->id,
            'invoice_type_id' => InvoiceTypeEnum::MONTHLY_INVOICE->id(),
            'invoice_status_id' => $status->id(), 'due_at' => $dueAt, 'total' => $price,
        ]);
        $invoice->items()->create(['service_id' => $service->id, 'quantity' => 1, 'price' => $price]);

        return $invoice;
    }

    public function test_device_acc_can_be_edited_and_synced_without_activating_the_account(): void
    {
        $id = $this->deviceAccount();
        DB::table('device_accounts')->where('id', $id)->update(['status' => 'pending']);
        $user = UserFactory::new()->create(['password' => 'test-password']);
        $user->givePermissionTo(Permission::findOrCreate('device-account-list', 'api'));
        $path = '/api/device-accounts/'.$id;

        $this->actingAs($user, 'api')->getJson($path)->assertOk()
            ->assertJsonPath('data.acc_number', 'ACC-1234567')
            ->assertJsonPath('data.can_edit_acc_number', false);
        $this->patchJson($path.'/acc-number', ['acc_number' => null])->assertForbidden();

        $user->givePermissionTo(Permission::findOrCreate('device-account-assign', 'api'));
        $this->patchJson($path.'/acc-number', ['acc_number' => ' ACC-EDITED '])->assertOk()
            ->assertJsonPath('data.acc_number', 'ACC-EDITED');
        $this->patchJson($path.'/acc-number', ['acc_number' => null])->assertOk()
            ->assertJsonPath('data.acc_number', null);

        $user->givePermissionTo(Permission::findOrCreate('starlink-operations.use', 'api'));
        $pairing = app(PairingService::class);
        $token = $pairing->exchange($pairing->start($user)['code'], 'Operations extension', null);
        $payload = [
            'account' => ['provider_account_reference' => 'ACC-SYNCED'],
            'service_line' => [
                'account_reference_id' => 'ACC-SYNCED',
                'terminal' => ['dish_serial_number' => 'TEST-SERIAL'],
            ],
        ];
        $sync = '/api/starlink/operations/provider-sync';
        $this->withToken($token->plainTextToken)->postJson($sync, $payload)->assertOk()
            ->assertJsonPath('outcome', 'safe_provider_update')
            ->assertJsonPath('account.acc_number', 'ACC-SYNCED');
        $this->postJson($sync, $payload)->assertOk()->assertJsonPath('outcome', 'exact_match');

        $payload['service_line']['account_reference_id'] = 'ACC-CONFLICT';
        $this->postJson($sync, $payload)->assertConflict()
            ->assertJsonPath('code', 'account_identifier_conflict');
        $this->assertDatabaseHas('device_accounts', [
            'id' => $id, 'acc_number' => 'ACC-SYNCED', 'status' => 'pending',
        ]);
    }

    public function test_editing_the_device_account_code_updates_invoice_display(): void
    {
        [$account, $service] = $this->subscriptionAccount();
        $invoice = $this->monthlyInvoice($account, $service, InvoiceStatusEnum::PENDING, '2026-11-06');
        $user = UserFactory::new()->create(['password' => 'test-password']);
        $user->givePermissionTo(
            Permission::findOrCreate('device-account-list', 'api'),
            Permission::findOrCreate('invoice-list', 'api'),
        );
        $accountPath = '/api/device-accounts/'.$account->id;
        $invoicePath = '/api/invoices/'.$invoice->id;

        $this->actingAs($user, 'api')->getJson($accountPath)->assertOk()
            ->assertJsonPath('data.can_edit_alameen_code', false);
        $this->patchJson($accountPath.'/alameen-code', ['alameen_code' => '000123'])->assertForbidden();

        $user->givePermissionTo(Permission::findOrCreate('device-account-assign', 'api'));
        $this->getJson($accountPath)->assertOk()->assertJsonPath('data.can_edit_alameen_code', true);
        $this->patchJson($accountPath.'/alameen-code', ['alameen_code' => ' 000123 '])->assertOk()
            ->assertJsonPath('data.alameen_code', '000123');
        $this->getJson($invoicePath)->assertOk()->assertJsonPath('data.devices.0.alameen_code', '000123');

        $this->patchJson($accountPath.'/alameen-code', ['alameen_code' => null])->assertOk()
            ->assertJsonPath('data.alameen_code', null);
        $this->getJson($invoicePath)->assertOk()->assertJsonPath('data.devices.0.alameen_code', null);
    }

    public function test_alameen_migration_backfills_from_legacy_devices(): void
    {
        $account = DeviceAccount::query()->findOrFail($this->deviceAccount());
        $customerDevice = $account->customerDevice;
        $user = UserFactory::new()->create(['password' => 'test-password']);
        Schema::table('device_accounts', fn (Blueprint $table) => $table->dropColumn('alameen_code'));
        Schema::table('customer_devices', fn (Blueprint $table) => $table->string('alameen_code')->nullable());
        Schema::table('devices', fn (Blueprint $table) => $table->string('alameen_code')->nullable());

        $deviceId = DB::table('devices')->insertGetId([
            'device_model_id' => $customerDevice->device_model_id, 'created_by_id' => $user->id,
            'serial_number' => 'INVENTORY-SERIAL', 'alameen_code' => '000456',
        ]);
        DB::table('customer_devices')->where('id', $customerDevice->id)->update([
            'device_id' => $deviceId, 'alameen_code' => '000123',
        ]);
        $fallbackDeviceId = DB::table('customer_devices')->insertGetId([
            'customer_id' => $account->customer_id, 'device_model_id' => $customerDevice->device_model_id,
            'device_id' => $deviceId, 'serial_number' => 'FALLBACK-SERIAL',
        ]);
        $fallback = $account->replicate(['acc_number', 'alameen_code']);
        $fallback->customer_device_id = $fallbackDeviceId;
        $fallback->save();

        $migration = require database_path('migrations/2026_11_24_120000_move_alameen_code_to_device_accounts.php');
        $migration->up();

        $this->assertSame('000123', $account->fresh()->alameen_code);
        $this->assertSame('000456', $fallback->fresh()->alameen_code);
        $this->assertFalse(Schema::hasColumn('customer_devices', 'alameen_code'));
        $this->assertFalse(Schema::hasColumn('devices', 'alameen_code'));
    }

    private function deviceAccount(): int
    {
        $city = DB::table('cities')->insertGetId(['name' => '{}', 'code' => 'TEST']);
        $area = DB::table('areas')->insertGetId(['city_id' => $city, 'name' => '{}']);
        $customer = DB::table('customers')->insertGetId([
            'area_id' => $area, 'full_name' => 'Test customer', 'type' => 'person',
            'email' => 'customer@example.test', 'mobile' => '0900000000',
        ]);
        $type = DB::table('device_types')->insertGetId(['name' => '{}']);
        $model = DB::table('device_models')->insertGetId(['name' => '{}', 'device_type_id' => $type]);
        $device = DB::table('customer_devices')->insertGetId([
            'customer_id' => $customer, 'device_model_id' => $model, 'serial_number' => 'TEST-SERIAL',
        ]);

        return DB::table('device_accounts')->insertGetId([
            'customer_id' => $customer, 'customer_device_id' => $device, 'acc_number' => 'ACC-1234567',
            'status' => 'active', 'expiry' => now()->addMonth(), 'join_date' => now()->subMonth()->toDateString(),
        ]);
    }
}
