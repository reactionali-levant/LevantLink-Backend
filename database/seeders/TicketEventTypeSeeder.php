<?php

namespace Database\Seeders;

use App\Enums\TicketEventTypeEnum;
use App\Models\Ticket\TicketEventType;
use Illuminate\Database\Seeder;

class TicketEventTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = array_map(function (TicketEventTypeEnum $case) {
            return [
                'id'   => $case->value,
                'name' => json_encode([
                    'ar' => $case->label(),
                    'en' => $case->nameEn(),
                ], JSON_UNESCAPED_UNICODE),
            ];
        }, TicketEventTypeEnum::cases());

        TicketEventType::upsert($types, ['id'], ['name']);
    }
}
