<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('starlink_provider_products', function (Blueprint $table): void {
            $table->string('product_id', 128)->primary();
            $table->char('region_code', 2);
            $table->string('name')->nullable();
            $table->string('description', 300)->nullable();
            $table->char('currency', 3)->nullable();
            $table->unsignedBigInteger('data_amount_bytes')->nullable();
            $table->string('data_role', 32)->nullable();
            $table->timestamp('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('starlink_provider_products');
    }
};
