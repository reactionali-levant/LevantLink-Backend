<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_billing_entry_invoices')) {
            return;
        }

        Schema::create('provider_billing_entry_invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('provider_billing_entry_id');
            $table->foreign('provider_billing_entry_id', 'pbei_entry_foreign')
                ->references('id')->on('provider_billing_entries')
                ->cascadeOnDelete();

            $table->string('invoice_number', 128);
            $table->string('account_number_snapshot', 64)->nullable();
            $table->timestamp('invoice_created_at')->nullable();
            $table->date('invoice_due_at')->nullable();
            $table->decimal('invoice_total_amount', 14, 2)->nullable();
            $table->char('invoice_currency', 3)->nullable();
            $table->integer('invoice_type_raw')->nullable();
            $table->integer('invoice_status_raw')->nullable();
            $table->timestamps();

            $table->unique(
                ['provider_billing_entry_id', 'invoice_number'],
                'pbei_entry_invoice_unique',
            );
            $table->index(['invoice_due_at'], 'pbei_invoice_due_at_index');
            $table->index(['invoice_number'], 'pbei_invoice_number_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_billing_entry_invoices');
    }
};
