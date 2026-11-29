<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_billing_day_settlements')) {
            return;
        }

        Schema::create('provider_billing_day_settlements', function (Blueprint $table): void {
            $table->id();
            $table->string('settlement_scope', 64);
            $table->date('paid_on');
            $table->timestamp('paid_at');
            $table->foreignId('paid_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('reverted_at')->nullable();
            $table->foreignId('reverted_by_user_id')->nullable()
                ->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['settlement_scope', 'paid_on'], 'pbds_scope_day_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_billing_day_settlements');
    }
};
