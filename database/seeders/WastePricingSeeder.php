<?php

namespace Database\Seeders;

use App\Models\Waste;
use App\Models\PocketSize;
use App\Models\WastePricing;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class WastePricingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $wastes = Waste::all();
        $sizes = PocketSize::all();

        $pricingData = [
            // Organic waste pricing
            'ORG' => [
                'Besar' => 50000,
                'Sedang' => 35000,
                'Kecil' => 20000,
            ],
            // Inorganic waste pricing
            'INORG' => [
                'Besar' => 75000,
                'Sedang' => 50000,
                'Kecil' => 30000,
            ],
        ];

        $today = Carbon::today();

        foreach ($wastes as $waste) {
            if (!isset($pricingData[$waste->code])) {
                continue;
            }

            foreach ($sizes as $size) {
                if (!isset($pricingData[$waste->code][$size->name])) {
                    continue;
                }

                WastePricing::updateOrCreate(
                    [
                        'waste_id' => $waste->id,
                        'pocket_size_id' => $size->id,
                        'effective_from' => $today,
                    ],
                    [
                        'price' => $pricingData[$waste->code][$size->name],
                        'effective_to' => null,
                    ]
                );
            }
        }

        $this->command->info('✓ Seeded waste pricing data for all waste types and pocket sizes');
    }
}
