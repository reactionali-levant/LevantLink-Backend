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
        Schema::create('supplier_daily_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->date('settlement_date');
            $table->decimal('total_real_amount', 12, 2)->default(0); 
            $table->integer('records_count')->default(0);            
            $table->boolean('is_settled')->default(false);            
            $table->foreignId('settled_by_user_id')->nullable()->constrained('users')->nullOnDelete(); 
            $table->timestamp('settled_at')->nullable();             
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_bill_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_bill_id')->constrained('supplier_bills')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); 
            $table->decimal('old_real_total', 12, 2)->nullable();
            $table->decimal('new_real_total', 12, 2)->nullable();
            $table->text('reason')->nullable();
            $table->string('action'); // update / soft_delete / rollback
            $table->timestamp('timestamp')->useCurrent();
            $table->timestamps();
        });

        Schema::create('supplier_bill_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_settlement_id')->nullable()->constrained('supplier_daily_settlements')->cascadeOnDelete();
            $table->foreignId('supplier_bill_id')->nullable()->constrained('supplier_bills')->cascadeOnDelete();
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_bill_attachments');
        Schema::dropIfExists('supplier_bill_audit_logs');
        Schema::dropIfExists('supplier_daily_settlements');
    }
};