<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('intake_requests')) {
            Schema::create('intake_requests', function (Blueprint $table): void {
                $table->id();
                $table->ulid('public_id')->unique();
                $table->string('type', 64);
                $table->string('status', 32)->default('submitted');
                $table->foreignId('device_account_id')->nullable()->constrained('device_accounts')->nullOnDelete();
                $table->string('acc_number', 64)->nullable();
                $table->foreignId('claimed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('convert_target', 64)->nullable();
                $table->string('handoff_reason', 64)->nullable();
                $table->json('payload')->nullable();
                $table->json('completion')->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->timestamp('handed_off_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();

                $table->index(['status', 'type']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('intake_requests');
    }
};
