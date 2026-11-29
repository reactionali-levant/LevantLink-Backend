<?php

namespace Database\Seeders;

use App\Models\Billing\PaymentWay;
use App\Models\Classification\Classification;
use App\Models\Invoice\Invoice;
use App\Models\User\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customer = Customer::first() ?? Customer::factory()->create();
        $paymentWay = PaymentWay::first() ?? PaymentWay::create(['name' => 'Cash']);
        $classification = Classification::first();
        $invoice = Invoice::first();

        DB::table('transactions')->insert([
            [
                'amount' => 150.00,
                'note' => 'عملية شحن رصيد حساب',
                'type' => 'credit',
                'status' => 'completed',
                'cancel_note' => null,
                'customer_id' => $customer->id,
                'payment_way_id' => $paymentWay->id,
                'invoice_id' => $invoice?->id,
                'classification_id' => $classification?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'amount' => 50.50,
                'note' => 'دفع قيمة فاتورة خدمات',
                'type' => 'debit',
                'status' => 'completed',
                'cancel_note' => null,
                'customer_id' => $customer->id,
                'payment_way_id' => $paymentWay->id,
                'invoice_id' => $invoice?->id,
                'classification_id' => $classification?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'amount' => 200.00,
                'note' => 'عملية ملغاة من قبل العميل',
                'type' => 'debit',
                'status' => 'cancelled',
                'cancel_note' => 'تم إلغاء العملية لعدم توفر الرصيد الكافي',
                'customer_id' => $customer->id,
                'payment_way_id' => $paymentWay->id,
                'invoice_id' => null,
                'classification_id' => $classification?->id,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}