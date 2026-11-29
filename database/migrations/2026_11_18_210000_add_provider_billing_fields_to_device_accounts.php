<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('device_accounts', function (Blueprint $table) {
            $table->string('acc_number')->nullable()->after('billing_account');
            $table->string('account_number')->nullable()->after('acc_number');
            $table->string('financial_status')->nullable()->after('account_number');
            $table->decimal('financial_value_amount', 12, 2)->nullable()->after('financial_status');
            $table->date('payment_due_date')->nullable()->after('financial_value_amount');
            $table->unsignedTinyInteger('payment_date')->nullable()->after('payment_due_date');

            $table->index('acc_number');
            $table->index('account_number');
            $table->index('payment_due_date');
        });
    }

    public function down(): void
    {
        Schema::table('device_accounts', function (Blueprint $table) {
            $table->dropIndex(['acc_number']);
            $table->dropIndex(['account_number']);
            $table->dropIndex(['payment_due_date']);
            $table->dropColumn([
                'acc_number',
                'account_number',
                'financial_status',
                'financial_value_amount',
                'payment_due_date',
                'payment_date',
            ]);
        });
    }
};
