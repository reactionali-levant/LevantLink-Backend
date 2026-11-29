<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('commercial_plan_prices', function (Blueprint $table): void {
            $table->bigInteger('supplier_price_minor')->nullable();
        });

        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->foreignId('commercial_plan_id')->nullable()->constrained('commercial_plans')->restrictOnDelete();
            $table->foreignId('commercial_plan_price_id')->nullable()->constrained('commercial_plan_prices')->restrictOnDelete();
            $table->foreignId('commercial_price_quote_id')->nullable()->constrained('commercial_price_quotes')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('commercial_price_quote_id');
            $table->dropConstrainedForeignId('commercial_plan_price_id');
            $table->dropConstrainedForeignId('commercial_plan_id');
        });

        Schema::table('commercial_plan_prices', function (Blueprint $table): void {
            $table->dropColumn('supplier_price_minor');
        });
    }
};
