<?php

namespace Database\Seeders;

use App\Enums\CustomerTypeEnum;
use App\Enums\InvoiceStatusEnum;
use App\Enums\ServiceTypeEnum;
use App\Models\Classification\Classification;
use App\Models\Device\DeviceAccount;
use App\Models\Device\DeviceModel;
use App\Models\Invoice\Invoice;
use App\Models\Invoice\InvoiceItem;
use App\Models\Invoice\InvoiceStatus;
use App\Models\Invoice\InvoiceType;
use App\Models\Service\Service;
use App\Models\User\Customer;
use App\Models\User\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class InvoiceSeeder extends Seeder
{
    public function run(): void
    {
        $govCustomer = Customer::query()
            ->where('type', CustomerTypeEnum::GOVERNMENT_AGENCY->value) 
            ->first();

        if (! $govCustomer) {
            $this->command->warn("No government agency customer found! Please seed a government customer first.");
            return;
        }

        $invoiceType = InvoiceType::first();
        $deviceAccount = DeviceAccount::first();
        $deviceModel = DeviceModel::first();
        $userId = User::query()->value('id');
        $classificationId = Classification::query()->value('id') ?? 1;

        $pendingStatusId = InvoiceStatus::query()->where('name', InvoiceStatusEnum::PENDING->value)->value('id');
        $paidStatusId = InvoiceStatus::query()->where('name', InvoiceStatusEnum::PAID->value)->value('id');

        if (! $pendingStatusId || ! $paidStatusId) {
            $this->command->warn("Invoice statuses (PENDING/PAID) missing in database!");
            return;
        }

        $subscriptionService = Service::where('type', ServiceTypeEnum::SUBSCRIPTION->value)->first() ?? Service::first();

        $invoice1 = Invoice::create([
            'parent_id'         => 1,
            'classification_id' => $classificationId,
            'customer_id'       => $govCustomer->id,
            'device_account_id' => $deviceAccount?->id,
            'invoice_type_id'   => $invoiceType?->id,
            'invoice_status_id' => $pendingStatusId,
            'real_total'        => 100.00,
            'total'             => 150.00,
            'note'              => 'فاتورة الدفعة الأولى - جهة حكومية',
            'paid_at'           => null,
            'due_at'            => now()->addDays(28),
            'created_at'        => Carbon::now()->subDays(5),
        ]);

        $invoice2 = Invoice::create([
            'parent_id'         => 2,
            'classification_id' => $classificationId,
            'customer_id'       => $govCustomer->id,
            'device_account_id' => $deviceAccount?->id,
            'invoice_type_id'   => $invoiceType?->id,
            'invoice_status_id' => $paidStatusId,
            'real_total'        => 270.00,
            'total'             => 300.00,
            'note'              => 'تم السداد بالكامل عن طريق التحويل البنكي',
            'due_at'            => now()->addDays(28),
            'paid_at'           => Carbon::now()->subDays(2),
            'paid_by_id'        => $userId,
            'created_at'        => Carbon::now()->subDays(10),
        ]);

        $invoice3 = Invoice::create([
            'parent_id'         => 1,
            'classification_id' => $classificationId,
            'customer_id'       => $govCustomer->id,
            'device_account_id' => $deviceAccount?->id,
            'invoice_type_id'   => $invoiceType?->id,
            'invoice_status_id' => $pendingStatusId,
            'real_total'        => 450.00,
            'total'             => 500.00,
            'note'              => 'فاتورة الدفعة الثانية المكملة للعقد رقم 1',
            'due_at'            => now()->addDays(28),
            'paid_at'           => null,
            'created_at'        => Carbon::now(),
        ]);

        if ($subscriptionService) {
            InvoiceItem::create([
                'invoice_id'      => $invoice1->id,
                'service_id'      => $subscriptionService->id,
                'device_model_id' => $deviceModel?->id,
                'quantity'        => 1,
                'price'           => 150.00,
                'note'            => 'رسوم إعداد وتفعيل الخدمة للمرة الأولى',
            ]);

            InvoiceItem::create([
                'invoice_id'      => $invoice2->id,
                'service_id'      => $subscriptionService->id,
                'device_model_id' => $deviceModel?->id,
                'quantity'        => 1,
                'price'           => 300.00,
                'note'            => 'اشتراك سنوي مع خصم التجديد المبكر',
            ]);

            InvoiceItem::create([
                'invoice_id'      => $invoice3->id,
                'service_id'      => $subscriptionService->id,
                'device_model_id' => $deviceModel?->id,
                'quantity'        => 1,
                'price'           => 500.00,
                'note'            => 'ترقية الباقة وتوسعة نطاق الأجهزة',
            ]);
        }
    }
}