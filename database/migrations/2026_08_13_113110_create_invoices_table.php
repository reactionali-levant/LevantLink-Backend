<?php

use App\Enums\InvoiceDiscountTypeEnum;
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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('device_account_id')->nullable()->constrained('device_accounts')->nullOnDelete();
            $table->foreignId('invoice_type_id')->constrained('invoice_types');
            $table->foreignId('invoice_status_id')->constrained('invoice_statuses');
            $table->decimal('total', 10, 2);
            $table->decimal('real_total', 10, 2)->nullable();
            $table->date('due_at');
            $table->string('discount_type')->nullable();
            $table->decimal('discount', 10, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
