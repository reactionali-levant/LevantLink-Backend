<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classifications', function (Blueprint $table) {
            $table->string('agency_structure', 16)->nullable();
        });

        DB::table('classifications')->whereNull('parent_id')->select('id')->chunkById(100, function ($roots) {
            $ids = $roots->pluck('id');
            $nested = DB::table('classifications')->whereIn('parent_id', $ids)->distinct()->pluck('parent_id');
            $direct = DB::table('customers')->whereIn('classification_id', $ids)
                ->where('type', 'government_agency')->distinct()->pluck('classification_id')->diff($nested);

            DB::table('classifications')->whereIn('id', $nested)->update(['agency_structure' => 'nested']);
            DB::table('classifications')->whereIn('id', $direct)->update(['agency_structure' => 'direct']);
        });
    }

    public function down(): void
    {
        Schema::table('classifications', function (Blueprint $table) {
            $table->dropColumn('agency_structure');
        });
    }
};
