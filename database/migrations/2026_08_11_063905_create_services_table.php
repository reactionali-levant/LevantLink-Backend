<?php

use App\Enums\ServiceTypeEnum;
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
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->decimal('price', 15, 2);
            $table->decimal('registration_price', 15, 2)->default(0.00);
            $table->decimal('upgrade_fee', 15, 2)->default(0.00);
            $table->decimal('downgrade_fee', 15, 2)->default(0.00);
            $table->string('type')->default(ServiceTypeEnum::SUBSCRIPTION->value);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
