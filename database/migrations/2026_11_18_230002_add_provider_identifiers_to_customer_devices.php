<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_devices', function (Blueprint $table): void {
            $table->string('kit_number', 64)->nullable()->index();
            $table->string('ut_number', 64)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('customer_devices', function (Blueprint $table): void {
            $table->dropIndex(['kit_number']);
            $table->dropIndex(['ut_number']);
            $table->dropColumn(['kit_number', 'ut_number']);
        });
    }
};
