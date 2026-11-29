<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_billing_invoice_batch_items', function (Blueprint $table): void {
            $table->boolean('is_free')->nullable();
            $table->foreignId('commercial_plan_price_id')->nullable()
                ->constrained('commercial_plan_prices', indexName: 'pbibi_plan_price_fk')->restrictOnDelete();
            $table->foreignId('commercial_price_quote_id')->nullable()
                ->constrained('commercial_price_quotes', indexName: 'pbibi_price_quote_fk')->restrictOnDelete();
            $table->bigInteger('supplier_amount_minor')->nullable();
            $table->bigInteger('supplier_baseline_minor')->nullable();
            $table->bigInteger('sell_price_minor')->nullable();
            $table->string('pricing_policy', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('provider_billing_invoice_batch_items', function (Blueprint $table): void {
            $table->dropForeign('pbibi_price_quote_fk');
            $table->dropForeign('pbibi_plan_price_fk');
            $table->dropColumn([
                'is_free', 'commercial_plan_price_id', 'commercial_price_quote_id', 'supplier_amount_minor',
                'supplier_baseline_minor', 'sell_price_minor', 'pricing_policy',
            ]);
        });
    }
};
