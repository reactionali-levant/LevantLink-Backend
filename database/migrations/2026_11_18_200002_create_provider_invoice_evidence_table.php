<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_invoice_evidence')) {
            return;
        }

        Schema::create('provider_invoice_evidence', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->date('evidence_date');
            $table->unsignedTinyInteger('billing_day');
            $table->string('disk_path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 64);
            $table->unsignedInteger('bytes');
            $table->char('sha256', 64);
            $table->foreignId('uploaded_by_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->foreignId('withdrawn_by_user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('withdrawal_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['evidence_date', 'sha256'], 'provider_invoice_evidence_dedup_unique');
            $table->index(['evidence_date', 'withdrawn_at'], 'provider_invoice_evidence_date_idx');
            $table->index(['billing_day', 'evidence_date'], 'provider_invoice_evidence_day_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_invoice_evidence');
    }
};
