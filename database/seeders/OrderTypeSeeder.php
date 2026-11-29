<?php

namespace Database\Seeders;

use App\Enums\StaticOrderTypeEnum;
use App\Models\Order\OrderType;
use Illuminate\Database\Seeder;

class OrderTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = array_map(function (StaticOrderTypeEnum $case) {
            return [
                'id'   => $case->value,
                'name' => json_encode([
                    'ar' => $case->label(),
                    'en' => $case->nameEn(),
                ], JSON_UNESCAPED_UNICODE),
            ];
        }, StaticOrderTypeEnum::cases());

        OrderType::upsert($types, ['id'], ['name']);
    }
}