<?php

namespace Database\Seeders;

use App\Enums\TicketStatusEnum;
use App\Models\Ticket\TicketStatus;
use Illuminate\Database\Seeder;

class TicketStatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = array_map(function (TicketStatusEnum $case) {
            return [
                'id'   => $case->value,
                'name' => json_encode([
                    'ar' => $case->label(),
                    'en' => $case->nameEn(),
                ], JSON_UNESCAPED_UNICODE),
            ];
        }, TicketStatusEnum::cases());

        TicketStatus::upsert($statuses, ['id'], ['name']);
    }
}
