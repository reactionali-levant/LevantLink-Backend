<?php

namespace Database\Seeders;

use App\Enums\OrderStatusEnum;
use App\Models\Order\OrderStatus;
use Illuminate\Database\Seeder;

class OrderStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = array_map(function (OrderStatusEnum $case) {
            return [
                'id'   => $case->value,
                'name' => json_encode([
                    'ar' => $case->label(),
                    'en' => $case->nameEn(),
                ], JSON_UNESCAPED_UNICODE),
            ];
        }, OrderStatusEnum::cases());

        OrderStatus::upsert($statuses, ['id'], ['name']);
    }
}