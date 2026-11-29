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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->cascadeOnDelete();
            $table->foreignId('customer_device_id')->nullable()->constrained('customer_devices')->cascadeOnDelete();
            $table->foreignId('order_type_id')->constrained('order_types');
            $table->foreignId('status_id')->constrained('order_statuses');
            $table->foreignId('invoice_id')->constrained('invoices');
            $table->text('cancel_note')->nullable();
            $table->foreignId('account_id')->nullable()->constrained('device_accounts')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
