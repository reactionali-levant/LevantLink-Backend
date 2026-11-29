<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Greenfield provider-billing ledger (ported from st-helper).
 *
 * Leaves existing supplier_bills / supplier_* tables untouched.
 * Account FK targets device_accounts (backend-starlink equivalent of starlink_accounts).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('provider_billing_entries')) {
            Schema::create('provider_billing_entries', function (Blueprint $table): void {
                $table->id();
                $table->char('public_id', 26)->unique();
                $table->uuid('submission_uuid')->unique();

                $table->foreignId('device_account_id')->nullable()
                    ->constrained('device_accounts')->nullOnDelete();

                $table->string('acc_snapshot', 64);
                $table->string('billing_account', 32)->nullable();
                $table->string('provider_login_snapshot', 255)->nullable();
                $table->string('account_billing_account_snapshot', 32)->nullable();

                $table->decimal('amount_usd', 12, 2);

                $table->char('billing_month', 7);
                $table->date('paid_on')->nullable();
                $table->string('operation_type', 32)->nullable();
                $table->date('due_date');

                $table->string('billing_period_month', 7)->nullable();
                $table->string('billing_period_state', 16)->nullable();
                $table->string('billing_period_reason', 48)->nullable();
                $table->timestamp('billing_period_anchor_failed_at')->nullable();
                $table->timestamp('billing_period_previous_paid_at')->nullable();
                $table->unsignedTinyInteger('billing_day_of_month')->nullable();
                $table->date('billing_due_date')->nullable();
                $table->date('billing_cycle_next_boundary_on')->nullable();
                $table->string('billing_period_source', 24)->nullable();

                $table->char('provider_currency', 3)->nullable();
                $table->decimal('provider_amount', 14, 2)->nullable();
                $table->string('provider_subject_id', 64)->nullable();
                $table->string('provider_billing_email', 190)->nullable();
                $table->string('provider_payment_public_id', 64)->nullable();
                $table->string('provider_processor_charge_id', 128)->nullable();
                $table->timestamp('provider_paid_at')->nullable();
                $table->string('supplier_note', 1000)->nullable();

                $table->string('match_state', 32);
                $table->string('invoice_attribution_state', 24)->default('legacy');
                $table->string('invoice_attribution_note', 190)->nullable();

                $table->foreignId('recorded_by_user_id')->nullable()
                    ->constrained('users')->nullOnDelete();
                $table->timestamp('recorded_at');

                $table->foreignId('corrects_entry_id')->nullable()
                    ->constrained('provider_billing_entries')->nullOnDelete();
                $table->foreignId('superseded_by_entry_id')->nullable()
                    ->constrained('provider_billing_entries')->nullOnDelete();
                $table->timestamp('superseded_at')->nullable();
                $table->string('correction_reason', 500)->nullable();

                $table->timestamp('deleted_at')->nullable();
                $table->foreignId('deleted_by_user_id')->nullable()
                    ->constrained('users')->nullOnDelete();
                $table->string('deletion_reason', 500)->nullable();

                $table->timestamps();

                $table->index(['billing_month', 'superseded_at'], 'provider_billing_month_idx');
                $table->index(['billing_account', 'billing_month'], 'provider_billing_mailbox_idx');
                $table->index(['acc_snapshot', 'billing_month'], 'provider_billing_acc_month_idx');
                $table->index('device_account_id', 'provider_billing_account_idx');
                $table->index(['paid_on', 'superseded_at'], 'provider_billing_paid_on_idx');
                $table->index(['operation_type', 'superseded_at'], 'provider_billing_operation_idx');
                $table->index(['invoice_attribution_state'], 'pbe_attribution_state_index');
                $table->index(['billing_period_month', 'superseded_at'], 'pbe_billing_period_idx');
                $table->index(['deleted_at', 'superseded_at'], 'provider_billing_effective_idx');
            });
        }

        if (! Schema::hasTable('provider_billing_capturers')) {
            Schema::create('provider_billing_capturers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('billing_account', 32);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['user_id', 'billing_account'], 'provider_billing_capturer_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_billing_capturers');

        if (Schema::hasTable('provider_billing_entries')) {
            Schema::table('provider_billing_entries', function (Blueprint $table): void {
                $table->dropForeign(['corrects_entry_id']);
                $table->dropForeign(['superseded_by_entry_id']);
            });
        }

        Schema::dropIfExists('provider_billing_entries');
    }
};
