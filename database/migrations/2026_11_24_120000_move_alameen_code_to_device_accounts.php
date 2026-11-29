<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('device_accounts', 'alameen_code')) {
            Schema::table('device_accounts', function (Blueprint $table): void {
                $table->string('alameen_code')->nullable();
            });
        }
        $hasCustomerCode = Schema::hasColumn('customer_devices', 'alameen_code');
        $hasInventoryCode = Schema::hasColumn('devices', 'alameen_code');
        foreach (['customer_devices' => $hasCustomerCode, 'devices' => $hasInventoryCode] as $table => $hasCode) {
            if ($hasCode) {
                Schema::table($table, function (Blueprint $table): void {
                    $table->dropColumn('alameen_code');
                });
            }
        }
    }

    public function down(): void
    {
        if (DB::table('device_accounts')->whereNotNull('alameen_code')->exists()) {
            throw new LogicException('Removing the account Alameen column would delete saved codes.');
        }

        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->dropColumn('alameen_code');
        });
    }
};
