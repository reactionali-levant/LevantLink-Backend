<?php

namespace Database\Seeders;

use App\Enums\PaymentWayStatusEnum;
use App\Enums\PaymentWayTypeEnum;
use App\Models\Billing\PaymentWay;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PaymentWaySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $paymentWays = array_map(function (PaymentWayTypeEnum $case) {
            return [
                'id'     => $case->value,
                'name'   => json_encode([
                    'ar' => $case->label(),
                    'en' => $case->nameEn(),
                ], JSON_UNESCAPED_UNICODE),
                'status' => PaymentWayStatusEnum::ACTIVE->value,
            ];
        }, PaymentWayTypeEnum::cases());

        PaymentWay::upsert($paymentWays, ['id'], ['name']);
    }
}
