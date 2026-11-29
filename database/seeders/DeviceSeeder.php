<?php

namespace Database\Seeders;

use App\Enums\CustomerTypeEnum;
use App\Enums\DeviceStatusEnum;
use App\Models\Device\CustomerDevice;
use App\Models\Device\Device;
use App\Models\Device\DeviceAccount;
use App\Models\Region\Area;
use App\Models\Region\City;
use App\Models\User\Customer;
use App\Models\User\User;
use App\Models\Warehouse\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DeviceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $city = City::firstOrCreate(
            ['code' => 'DAM-01'],
            ['name' => ['ar' => 'دمشق', 'en' => 'Damascus']]
        );

        $area = Area::firstOrCreate(
            ['code' => 'MAIN-01'],
            [
                'name'    => ['ar' => 'المنطقة الرئيسية', 'en' => 'Main Area'],
                'city_id' => $city->id,
            ]
        );

        $customer = Customer::firstOrCreate(
            ['email' => 'customer@omniya.com'],
            [
                'classification_id' => 1,
                'full_name' => 'زبون تجريبي',
                'mobile'    => '0912345678',
                'area_id'   => $area->id,
                'address'   => 'قصاع',
                'type'      => CustomerTypeEnum::COMPANY->value,
                'email_verified_at' => now(),
            ]
        );

        $deviceModelId = DB::table('device_models')->value('id');
        if (! $deviceModelId) {
            $deviceModelId = DB::table('device_models')->insertGetId([
                'name' => 'Default Model',
            ]);
        }

        $warehouse = Warehouse::firstOrCreate(
            ['area_id' => $area->id],
            [
                'name' => ['ar' => 'المستودع الرئيسي', 'en' => 'Main Warehouse'],
            ]
        );

        $user = User::firstOrCreate(
            ['email' => 'admin@omniya.com'],
            [
                'name'     => 'System Admin',
                'username' => 'admin',
                'mobile'   => '0900000000',
                'password' => bcrypt('password'),
            ]
        );

        $starlinkKit = Device::firstOrCreate(
            ['serial_number' => 'SL-GEN3-001'],
            [
                'device_model_id' => $deviceModelId,
                'warehouse_id'    => $warehouse->id,
                'created_by_id'   => $user->id,
                'price'           => 1200.00,
                'status'          => DeviceStatusEnum::AVAILABLE,
            ]
        );

        $tpLinkRouter = Device::firstOrCreate(
            ['serial_number' => 'TPL-AX3000-002'],
            [
                'device_model_id' => $deviceModelId,
                'warehouse_id'    => $warehouse->id,
                'created_by_id'   => $user->id,
                'price'           => 250.00,
                'status'          => DeviceStatusEnum::SOLD,
            ]
        );

        $wifiMesh = Device::firstOrCreate(
            ['serial_number' => 'MESH-EXT-003'],
            [
                'device_model_id' => $deviceModelId,
                'warehouse_id'    => $warehouse->id,
                'created_by_id'   => $user->id,
                'price'           => 180.00,
                'status'          => DeviceStatusEnum::DISPOSED,
            ]
        );

        $externalPendingDevice = Device::firstOrCreate(
            ['serial_number' => 'EXT-DISH-004'],
            [
                'device_model_id' => $deviceModelId,
                'warehouse_id'    => $warehouse->id,
                'created_by_id'   => $user->id,
                'price'           => 0.00,
                'status'          => DeviceStatusEnum::AVAILABLE,
            ]
        );

        $customerStarlink = CustomerDevice::firstOrCreate(
            [
                'customer_id'     => $customer->id,
                'serial_number'   => $starlinkKit->serial_number,
            ],
            [
                'device_model_id' => $deviceModelId,
                'device_id'       => $starlinkKit->id,
                'status'          => 'pending',
            ]
        );

        $customerTpLink = CustomerDevice::firstOrCreate(
            [
                'customer_id'     => $customer->id,
                'serial_number'   => $tpLinkRouter->serial_number,
            ],
            [
                'device_model_id' => $deviceModelId,
                'device_id'       => $tpLinkRouter->id,
                'status'          => 'pending',
            ]
        );

        $customerExternal = CustomerDevice::firstOrCreate(
            [
                'customer_id'     => $customer->id,
                'serial_number'   => $externalPendingDevice->serial_number,
            ],
            [
                'device_model_id' => $deviceModelId,
                'device_id'       => $externalPendingDevice->id,
                'status'          => 'pending',
            ]
        );

        DeviceAccount::firstOrCreate(
            [
                'customer_id'        => $customer->id,
                'customer_device_id' => $customerStarlink->id,
            ],
            [
                'status'    => 'active',
                'expiry'    => now()->addMonths(1),
                'join_date' => now()->toDateString(),
            ]
        );

        DeviceAccount::firstOrCreate(
            [
                'customer_id'        => $customer->id,
                'customer_device_id' => $customerTpLink->id,
            ],
            [
                'status'    => 'active',
                'expiry'    => now()->addMonths(6),
                'join_date' => now()->toDateString(),
            ]
        );

        DeviceAccount::firstOrCreate(
            [
                'customer_id'        => $customer->id,
                'customer_device_id' => $customerExternal->id,
            ],
            [
                'status'    => 'suspended',
                'expiry'    => now()->addMonths(3),
                'join_date' => now()->toDateString(),
            ]
        );
    }
}
