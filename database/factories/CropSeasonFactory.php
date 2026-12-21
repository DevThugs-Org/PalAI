<?php

namespace Database\Factories;

use App\Models\FarmPlot;
use Illuminate\Database\Eloquent\Factories\Factory;

class CropSeasonFactory extends Factory
{
    public function definition(): array
    {
        return ['farm_plot_id' => FarmPlot::factory(), 'variety' => 'Rice', 'planted_on' => today()->subMonth(), 'status' => 'active'];
    }
}
