<?php

use App\Enums\SupplierBillStatusEnum;
use App\Enums\UserStatusEnum;
use App\Models\Supplier\Supplier;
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
        Schema::create('supplier_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnDelete();
            $table->string('starlink_acc_number')->nullable();      
            $table->string('billing_account')->nullable();        
            $table->decimal('real_total', 12, 2)->default(0);   
            $table->string('starlink_currency')->default('USD');   
            $table->string('billing_cycle')->nullable();          
            $table->string('operation_type')->nullable();           
            $table->text('notes')->nullable();                     
            $table->string('status')->default(SupplierBillStatusEnum::PENDING->value);         
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_bills');
    }
};
