<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('device_account_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')
                ->constrained('services')
                ->cascadeOnDelete();

            $table->foreignId('device_account_id')
                ->constrained('device_accounts')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('device_account_services');
    }
};
