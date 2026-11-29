<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;
use PharData;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

final class LevantOpsExtensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_extension_can_download_pair_and_revoke_through_the_dashboard(): void
    {
        $operator = User::factory()->create(['password' => 'test-password']);
        $permission = Permission::findOrCreate('starlink-operations.use', 'api');
        $operator->givePermissionTo($permission);
        Passport::actingAs($operator);

        $download = $this->get('/api/platform/extensions/levant-ops/download')->assertDownload('levant-ops.zip');
        $file = $download->baseResponse->getFile()->getPathname();
        try {
            $archive = new PharData($file);
            $manifest = json_decode($archive['manifest.json']->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('Levant OPS', $manifest['name']);
            foreach ($manifest['content_scripts'] as $script) {
                foreach ([...($script['js'] ?? []), ...($script['css'] ?? [])] as $asset) {
                    $this->assertTrue(isset($archive[$asset]), $asset);
                }
            }
            $this->assertTrue(isset($archive[$manifest['background']['service_worker']]));
            $this->assertTrue(isset($archive['auto-sync-queue.js']));
            $this->assertTrue(isset($archive['event-outbox.js']));
        } finally {
            unset($archive);
            unlink($file);
        }

        $code = $this->postJson('/api/platform/pairing', ['label' => 'Levant OPS'])->assertOk()->json('code');
        $paired = $this->postJson('/api/platform/pairing/exchange', ['code' => $code])->assertOk();
        $this->postJson('/api/platform/pairing/exchange', ['code' => $code])->assertUnprocessable();
        $headers = ['Authorization' => 'Bearer '.$paired->json('token')];
        $this->getJson('/api/starlink/operations/capabilities', $headers)->assertOk()
            ->assertJsonPath('operations', true)
            ->assertJsonPath('provider_sync.snapshot_version', 1);

        $this->postJson('/api/starlink/operations/provider-products/catalog-capture', [
            'products' => [['product_id' => 'cy-example', 'name' => 'Observed product']],
        ], $headers)->assertOk()->assertJsonPath('captured', 1);
        $this->assertDatabaseHas('starlink_provider_products', ['product_id' => 'cy-example', 'region_code' => 'CY']);

        $operator->revokePermissionTo($permission);
        $this->getJson('/api/starlink/operations/capabilities', $headers)->assertOk()->assertJsonPath('operations', false);
        $this->postJson('/api/starlink/operations/events', ['operation' => 'service_pause'], $headers)->assertForbidden();
        $this->postJson('/api/starlink/latest-code', ['alias' => 'ungranted@example.test'], $headers)
            ->assertForbidden()->assertJsonPath('status', 'forbidden_account');

        $tokenId = $paired->json('token_id');
        $this->getJson('/api/platform/extension-tokens')->assertOk()->assertJsonPath('0.id', $tokenId);
        Passport::actingAs(User::factory()->create(['password' => 'test-password']));
        $this->deleteJson('/api/platform/extension-tokens/'.$tokenId)->assertNotFound();
        Passport::actingAs($operator);
        $this->deleteJson('/api/platform/extension-tokens/'.$tokenId)->assertNoContent();
        $this->getJson('/api/starlink/operations/capabilities', $headers)->assertUnauthorized();
        $this->assertFalse(DB::table('personal_access_tokens')->where('id', $tokenId)->exists());
    }

    public function test_extension_can_verify_billing_and_retry_a_sync_without_reapplying_it(): void
    {
        $operator = User::factory()->create(['password' => 'test-password']);
        $operator->givePermissionTo(Permission::findOrCreate('starlink-operations.use', 'api'));
        Passport::actingAs($operator);
        $code = $this->postJson('/api/platform/pairing')->assertOk()->json('code');
        $token = $this->postJson('/api/platform/pairing/exchange', ['code' => $code])->assertOk()->json('token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $accountId = $this->createAccount();
        $identity = [
            'dish_serial_number' => 'TEST-SERIAL',
            'alias_evidence' => [['source' => 'login', 'email' => 'ahmadsyria42@shamstar.site']],
        ];
        $reservation = $this->postJson('/api/starlink/billing-account/reservations', $identity + [
            'billing_day' => 15,
        ], $headers)->assertCreated()->json();
        $verification = $identity + [
            'billing_day' => 15,
            'reservation_id' => $reservation['reservation_id'],
            'expected_billing_email' => $reservation['billing_email'],
            'expected_outcome' => $reservation['outcome'],
        ];
        $this->postJson('/api/starlink/billing-account/verify', $verification, $headers)
            ->assertOk()->assertJsonPath('reservation_state', 'active');
        $this->postJson('/api/starlink/billing-account/verify', array_replace($verification, [
            'expected_billing_email' => 'other@example.test',
        ]), $headers)->assertConflict()->assertJsonPath('code', 'allocation_verification_failed');
        $this->postJson('/api/starlink/billing-account/reservations/'.$reservation['reservation_id'].'/commit', [], $headers)
            ->assertOk();
        $this->postJson('/api/starlink/billing-account/verify', $verification, $headers)
            ->assertOk()->assertJsonPath('reservation_state', 'committed');

        $snapshot = [
            'snapshot_version' => 1,
            'client_operation_id' => 'a7749fb4-e56a-4ee4-ad9d-fd166a49796a',
            'alias_evidence' => $identity['alias_evidence'],
            'account' => ['provider_account_reference' => 'ACC-LEVANT-42'],
            'service_line' => ['terminal' => ['dish_serial_number' => 'TEST-SERIAL']],
            'billing' => ['billing_day_of_month' => 15, 'next_due_date' => '2026-12-15T00:00:00Z'],
        ];
        $path = '/api/starlink/operations/provider-sync';
        $first = $this->postJson($path, $snapshot, $headers)->assertOk()->assertJsonPath('outcome', 'safe_provider_update');
        $this->postJson($path, $snapshot, $headers)->assertOk()->assertExactJson($first->json());
        $snapshot['billing']['billing_day_of_month'] = 16;
        $this->postJson($path, $snapshot, $headers)->assertConflict()->assertJsonPath('code', 'provider_sync_operation_reused');
        $this->assertDatabaseHas('device_accounts', ['id' => $accountId, 'acc_number' => 'ACC-LEVANT-42', 'payment_date' => 15]);

        config(['starlink_extension.report.bot_token' => 'test-token', 'starlink_extension.report.chat_id' => 'test-chat']);
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 42]])]);
        $path = '/api/starlink/operations/report';
        $this->postJson($path, ['message' => 'Test report', 'chat_id' => 'client-chat'], $headers)->assertUnprocessable();
        $this->postJson($path, ['message' => 'Test report', 'dish_serial_number' => 'TEST-SERIAL'], $headers)
            ->assertOk()->assertJsonPath('message_id', 42);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['chat_id'] === 'test-chat');
    }

    private function createAccount(): int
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
            'customer_id' => $customer, 'customer_device_id' => $device, 'account_number' => '42',
            'status' => 'active', 'expiry' => now()->addMonth(), 'join_date' => now()->subMonth()->toDateString(),
        ]);
    }
}
