<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Greenfield commercial-plan schema matching the stub models used by
 * AccountCommercialPlanHistory / invoice population.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('commercial_plans')) {
            Schema::create('commercial_plans', function (Blueprint $table): void {
                $table->id();
                $table->string('key', 64)->unique();
                $table->string('name_ar', 255);
                $table->string('description', 1000)->nullable();
                $table->unsignedInteger('data_allowance_gb')->nullable();
                $table->boolean('is_unlimited')->default(false);
                $table->boolean('has_data_blocks')->default(false);
                $table->string('status', 16)->default('draft');
                $table->boolean('visible_in_new_activation')->default(false);
                $table->boolean('visible_in_plan_change')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('service_type', 32)->nullable();
                $table->json('eligibility')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('commercial_plan_prices')) {
            Schema::create('commercial_plan_prices', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('commercial_plan_id')->constrained('commercial_plans')->restrictOnDelete();
                $table->char('currency', 3)->nullable();
                $table->unsignedTinyInteger('minor_unit_exponent')->default(2);
                $table->bigInteger('sell_price_minor');
                $table->bigInteger('cost_minor')->nullable();
                $table->string('billing_cycle', 16)->default('monthly');
                $table->json('fees')->nullable();
                $table->unsignedInteger('tax_rate_bp')->nullable();
                $table->bigInteger('tax_minor')->nullable();
                $table->timestamp('effective_from');
                $table->timestamp('effective_to')->nullable();
                $table->timestamps();

                $table->index(['commercial_plan_id', 'effective_from'], 'cpp_plan_from_index');
            });
        }

        if (! Schema::hasTable('commercial_price_quotes')) {
            Schema::create('commercial_price_quotes', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('commercial_plan_id')->nullable()->constrained('commercial_plans')->nullOnDelete();
                $table->bigInteger('sell_price_minor')->nullable();
                $table->bigInteger('cost_minor')->nullable();
                $table->char('currency', 3)->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('account_commercial_plan_periods')) {
            Schema::create('account_commercial_plan_periods', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('device_account_id')->constrained('device_accounts')->cascadeOnDelete();
                $table->foreignId('commercial_plan_id')->nullable()->constrained('commercial_plans')->restrictOnDelete();
                $table->foreignId('commercial_plan_price_id')->nullable()->constrained('commercial_plan_prices')->restrictOnDelete();
                $table->foreignId('commercial_price_quote_id')->nullable()
                    ->constrained('commercial_price_quotes', indexName: 'acpp_price_quote_fk')->restrictOnDelete();
                $table->timestamp('effective_from')->nullable();
                $table->timestamp('effective_to')->nullable();
                $table->unsignedTinyInteger('open_slot')->nullable();
                $table->string('source', 32);
                $table->string('source_reference', 64)->nullable();
                $table->boolean('after_unrecorded_change')->default(false);
                $table->unsignedBigInteger('recorded_by_user_id')->nullable();
                $table->timestamp('recorded_at');

                $table->unique(['device_account_id', 'open_slot'], 'acpp_one_open_per_account');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_commercial_plan_periods');
        Schema::dropIfExists('commercial_price_quotes');
        Schema::dropIfExists('commercial_plan_prices');
        Schema::dropIfExists('commercial_plans');
    }
};
