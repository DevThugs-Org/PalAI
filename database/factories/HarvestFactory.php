<?php

namespace Database\Factories;

use App\Models\CropSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

class HarvestFactory extends Factory
{
    public function definition(): array
    {
        return ['crop_season_id' => CropSeason::factory(), 'harvested_on' => today(), 'quantity_kg' => 10, 'price_per_kg_centavos' => 1500];
    }
}
