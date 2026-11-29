<?php

namespace Database\Seeders;

use App\Enums\OrderUpdateTypeEnum;
use App\Models\Device\CustomerDevice;
use App\Models\Device\Device;
use App\Models\Device\DeviceAccount;
use App\Models\Device\DeviceModel;
use App\Models\Invoice\Invoice;
use App\Models\Order\Order;
use App\Models\Order\OrderPurchase;
use App\Models\Order\OrderStatus;
use App\Models\Order\OrderType;
use App\Models\Order\OrderUpdate;
use App\Models\Service\Service;
use App\Models\User\Customer;
use App\Models\Warehouse\Warehouse;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Customer::first() ?? Customer::factory()->create();
        $warehouse = Warehouse::first() ?? Warehouse::factory()->create();
        $orderType = OrderType::first() ?? OrderType::create(['name' => ['ar' => 'شراء جهاز', 'en' => 'Device Purchase']]);
        $status = OrderStatus::first() ?? OrderStatus::create(['name' => ['ar' => 'مكتمل', 'en' => 'Completed']]);

        $invoice = Invoice::first() ?? Invoice::factory()->create();

        $account = DeviceAccount::first();
        $customerDevice = CustomerDevice::first();
        $serviceOld = Service::first();
        $serviceNew = Service::skip(1)->first() ?? $serviceOld;
        $device = Device::first();
        $deviceModel = DeviceModel::first();

        $order = Order::create([
            'customer_id'        => $customer->id,
            'warehouse_id'       => $warehouse->id,
            'order_type_id'      => $orderType->id,
            'status_id'          => $status->id,
            'invoice_id'         => $invoice->id,
            'account_id'         => $account?->id,
            'customer_device_id' => $customerDevice?->id,
            'cancel_note'        => null,
        ]);

        if ($device && $deviceModel) {
            OrderPurchase::create([
                'order_id'        => $order->id,
                'device_model_id' => $deviceModel->id,
                'quantity'        => 2,
            ]);
        }

        if ($serviceOld && $serviceNew) {
            OrderUpdate::create([
                'order_id'        => $order->id,
                'old_service_id'  => $serviceOld->id,
                'new_service_id'  => $serviceNew->id,
                'days_difference' => 15,
                'type'            => OrderUpdateTypeEnum::cases()[0] ?? 'upgrade',
            ]);
        }

        $cancelledStatus = OrderStatus::where('name->en', 'Cancelled')->first() ?? $status;
        Order::create([
            'customer_id'   => $customer->id,
            'warehouse_id'  => $warehouse->id,
            'order_type_id' => $orderType->id,
            'status_id'     => $cancelledStatus->id,
            'account_id'         => $account?->id,
            'invoice_id'    => $invoice->id,
            'customer_device_id' => $customerDevice?->id,
            'cancel_note'   => 'تم إلغاء الطلب بناءً على رغبة العميل.',
        ]);
    }
}
