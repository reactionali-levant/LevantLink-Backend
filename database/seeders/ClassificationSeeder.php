<?php

namespace Database\Seeders;

use App\Models\Classification\Classification;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ClassificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Classification::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $classifications = [
            [
                'id'        => 1,
                'name'      => [
                    'ar' => 'وزارة خارجية',
                    'en' => 'Ministry of Foreign Affairs',
                ],
                'balance'   => 105.00,
                'parent_id' => null,
            ],
            [
                'id'        => 2,
                'name'      => [
                    'ar' => 'وزارة خارجية مكتب 1',
                    'en' => 'Ministry of Foreign Affairs, Office 1',
                ],
                'balance'   => 2000.00,
                'parent_id' => 1,

            ],
            [
                'id'        => 3,
                'name'      => [
                    'ar' => 'وزارة خارجية مكتب 2',
                    'en' => 'Ministry of Foreign Affairs, Office 2',
                ],
                'balance'   => 1550.00,
                'parent_id' => 1,

            ],
            [
                'id'        => 4,
                'name'      => [
                    'ar' => 'وزارة داخلية',
                    'en' => 'Ministry of Interior',
                ],
                'balance'   => 122.00,
                'parent_id' => null,

            ],
            [
                'id'        => 5,
                'name'      => [
                    'ar' => 'وزارة داخلية مكتب 1',
                    'en' => 'Ministry of Interior, office 1',
                ],
                'balance'   => 3000.00,
                'parent_id' => 4,

            ],
        ];

        foreach ($classifications as $classification) {
            Classification::create($classification);
        }
    }
}
