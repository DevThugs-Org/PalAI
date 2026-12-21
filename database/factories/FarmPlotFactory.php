<?php

namespace Database\Factories;

use App\Models\Farm;
use Illuminate\Database\Eloquent\Factories\Factory;

class FarmPlotFactory extends Factory
{
    public function definition(): array
    {
        return ['farm_id' => Farm::factory(), 'name' => fake()->unique()->word(), 'area_ha' => 1];
    }
}
