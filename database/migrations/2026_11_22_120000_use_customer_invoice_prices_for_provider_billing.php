<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('provider_billing_invoice_batch_items')
            ->whereNull('pricing_policy')
            ->where(function ($items): void {
                $items->whereNotNull('commercial_plan_price_id')->orWhereNotNull('commercial_price_quote_id');
            })
            ->update(['pricing_policy' => 'legacy_commercial_snapshot']);

        Schema::table('provider_billing_invoice_batch_items', function (Blueprint $table): void {
            // Keep the source ID in the issued snapshot even if the customer invoice is later removed.
            $table->unsignedBigInteger('customer_invoice_item_id')->nullable();
            if (Schema::getConnection()->getDriverName() === 'sqlite') {
                $table->dropForeign(['commercial_plan_price_id']);
                $table->dropForeign(['commercial_price_quote_id']);
            } else {
                $table->dropForeign('pbibi_plan_price_fk');
                $table->dropForeign('pbibi_price_quote_fk');
            }
        });
        Schema::table('provider_billing_invoice_batch_items', function (Blueprint $table): void {
            $table->dropColumn(['commercial_plan_price_id', 'commercial_price_quote_id']);
        });

        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->dropForeign(['commercial_plan_id']);
            $table->dropForeign(['commercial_plan_price_id']);
            $table->dropForeign(['commercial_price_quote_id']);
        });
        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->dropColumn(['commercial_plan_id', 'commercial_plan_price_id', 'commercial_price_quote_id']);
        });

        Schema::dropIfExists('account_commercial_plan_periods');
        Schema::dropIfExists('commercial_price_quotes');
        Schema::dropIfExists('commercial_plan_prices');
        Schema::dropIfExists('commercial_plans');
    }

    public function down(): void
    {
        throw new LogicException('Restore a database backup to recover retired commercial plans and account assignments.');
    }
};
