<?php

namespace Database\Factories;

use App\Models\CropSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

class FarmActivityFactory extends Factory
{
    public function definition(): array
    {
        return ['crop_season_id' => CropSeason::factory(), 'type' => 'observation', 'growth_stage' => 'Heading', 'performed_at' => now(), 'notes' => 'Healthy'];
    }
}
