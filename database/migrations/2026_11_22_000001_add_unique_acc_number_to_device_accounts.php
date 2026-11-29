<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->unique('acc_number');
        });
    }

    public function down(): void
    {
        Schema::table('device_accounts', function (Blueprint $table): void {
            $table->dropUnique(['acc_number']);
        });
    }
};
