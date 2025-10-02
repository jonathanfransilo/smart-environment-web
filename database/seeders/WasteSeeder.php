<?php

namespace Database\Seeders;

use App\Models\Waste;
use Illuminate\Database\Seeder;

class WasteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wastes = [
            [
                'code' => 'ORG',
                'category' => 'organic',
            ],
            [
                'code' => 'INORG',
                'category' => 'inorganic',
            ],
        ];

        foreach ($wastes as $waste) {
            Waste::updateOrCreate(
                ['code' => $waste['code']],
                $waste
            );
        }

        $this->command->info('✓ Seeded ' . count($wastes) . ' waste types');
    }
}
