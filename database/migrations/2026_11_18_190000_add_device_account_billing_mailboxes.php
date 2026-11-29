<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('device_accounts', 'billing_account')) {
            Schema::table('device_accounts', function (Blueprint $table) {
                $table->string('billing_account')->nullable()->after('join_date');
            });
        }

        if (! Schema::hasTable('billing_allocation_locks')) {
            Schema::create('billing_allocation_locks', function (Blueprint $table) {
                $table->unsignedTinyInteger('billing_day')->primary();
            });
        }

        $reservations = 'billing_account_reservations';
        if (! Schema::hasTable($reservations)) {
            Schema::create($reservations, function (Blueprint $table) {
                $table->id();
                $table->string('public_id');
                $table->string('billing_account');
                $table->unsignedTinyInteger('billing_day');
                $table->string('previous_billing_account')->nullable();
                $table->foreignId('device_account_id')->constrained('device_accounts')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status');
                $table->unsignedTinyInteger('active_slot')->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('committed_at')->nullable();
                $table->timestamps();
            });
        }

        // MySQL can leave the table in place when a later index statement fails.
        $hasPublicIdIndex = Schema::hasIndex($reservations, ['public_id'], 'unique');
        $hasActiveSlotIndex = Schema::hasIndex($reservations, ['device_account_id', 'active_slot'], 'unique');
        $hasDayStatusIndex = Schema::hasIndex($reservations, ['billing_day', 'status']);

        Schema::table($reservations, function (Blueprint $table) use ($hasPublicIdIndex, $hasActiveSlotIndex, $hasDayStatusIndex) {
            if (! $hasPublicIdIndex) {
                $table->unique('public_id');
            }
            if (! $hasActiveSlotIndex) {
                $table->unique(['device_account_id', 'active_slot'], 'bar_account_active_slot_unique');
            }
            if (! $hasDayStatusIndex) {
                $table->index(['billing_day', 'status']);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_account_reservations');
        Schema::dropIfExists('billing_allocation_locks');

        Schema::table('device_accounts', function (Blueprint $table) {
            $table->dropColumn('billing_account');
        });
    }
};
