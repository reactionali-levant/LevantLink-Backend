<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('operation_events')) {
            Schema::create('operation_events', function (Blueprint $table): void {
                $table->id();
                $table->uuid('event_uuid')->unique();
                $table->foreignId('device_account_id')->nullable()->constrained('device_accounts')->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('operation', 64);
                $table->string('source', 32)->default('extension');
                $table->string('acc_number', 64)->nullable();
                $table->string('serial_number', 64)->nullable();
                $table->json('payload')->nullable();
                $table->timestamp('occurred_at')->nullable();
                $table->timestamps();

                $table->index(['operation', 'created_at']);
            });
        }

        if (! Schema::hasTable('plan_change_executions')) {
            Schema::create('plan_change_executions', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->foreignId('device_account_id')->nullable()->constrained('device_accounts')->nullOnDelete();
                $table->foreignId('claimed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('request_reference', 64)->nullable();
                $table->string('state', 32)->default('claimed');
                $table->string('current_package', 32)->nullable();
                $table->string('target_package', 32)->nullable();
                $table->string('current_product_id', 64)->nullable();
                $table->string('target_product_id', 64)->nullable();
                $table->string('outcome', 32)->nullable();
                $table->unsignedSmallInteger('http_status')->nullable();
                $table->json('provider_error_codes')->nullable();
                $table->json('details')->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->timestamp('reported_at')->nullable();
                $table->timestamps();

                $table->index(['state', 'claimed_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_change_executions');
        Schema::dropIfExists('operation_events');
    }
};
