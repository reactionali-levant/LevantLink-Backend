<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classification invoice export tables (split policies / months / batches / items).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createSplitPolicies();
        $this->createMonths();
        $this->createBatches();
        $this->createBatchItems();
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_billing_invoice_batch_items');
        Schema::dropIfExists('provider_billing_invoice_batches');
        Schema::dropIfExists('provider_billing_invoice_months');
        Schema::dropIfExists('provider_billing_invoice_split_policies');
    }

    private function createSplitPolicies(): void
    {
        if (Schema::hasTable('provider_billing_invoice_split_policies')) {
            return;
        }

        Schema::create('provider_billing_invoice_split_policies', function (Blueprint $table): void {
            $table->id();
            $table->char('effective_from_month', 7)->unique('pbisp_effective_month_unique');
            $table->unsignedTinyInteger('split_day');
            $table->foreignId('updated_by_user_id')->nullable()
                ->constrained(table: 'users', indexName: 'pbisp_updated_by_fk')->nullOnDelete();
            $table->timestamps();
        });
    }

    private function createMonths(): void
    {
        if (Schema::hasTable('provider_billing_invoice_months')) {
            return;
        }

        Schema::create('provider_billing_invoice_months', function (Blueprint $table): void {
            $table->id();
            $table->char('billing_month', 7)->unique('pbim_month_unique');
            $table->unsignedTinyInteger('split_day');
            $table->foreignId('pinned_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    private function createBatches(): void
    {
        if (Schema::hasTable('provider_billing_invoice_batches')) {
            return;
        }

        Schema::create('provider_billing_invoice_batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_month_id')
                ->constrained('provider_billing_invoice_months')->restrictOnDelete();
            $table->char('period_index', 1);
            $table->unsignedInteger('revision');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedTinyInteger('split_day_used');
            $table->unsignedInteger('entry_count');
            $table->unsignedInteger('classification_file_count');
            $table->unsignedInteger('unclassified_count');
            $table->decimal('total_customer_due_usd', 14, 2);
            $table->string('zip_disk_path', 255);
            $table->char('zip_sha256', 64);
            $table->foreignId('generated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['invoice_month_id', 'period_index', 'revision'], 'pbib_period_revision_unique');
            $table->index(['invoice_month_id', 'period_index', 'revision'], 'pbib_latest_idx');
        });
    }

    private function createBatchItems(): void
    {
        if (Schema::hasTable('provider_billing_invoice_batch_items')) {
            return;
        }

        Schema::create('provider_billing_invoice_batch_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')
                ->constrained('provider_billing_invoice_batches')->cascadeOnDelete();
            $table->foreignId('provider_billing_entry_id')
                ->constrained(table: 'provider_billing_entries', indexName: 'pbibi_entry_fk')
                ->restrictOnDelete();
            $table->char('billing_fingerprint', 64);
            $table->char('master_data_fingerprint', 64);
            $table->foreignId('classification_id')->nullable()
                ->constrained('classifications')->nullOnDelete();
            $table->decimal('customer_due_usd', 12, 2);
            $table->timestamps();

            $table->unique(['batch_id', 'provider_billing_entry_id'], 'pbibi_batch_entry_unique');
            $table->index('provider_billing_entry_id', 'pbibi_entry_idx');
        });
    }
};
