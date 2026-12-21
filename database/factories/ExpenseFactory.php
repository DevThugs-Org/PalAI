<?php

namespace Database\Factories;

use App\Models\CropSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return ['crop_season_id' => CropSeason::factory(), 'category' => 'labor', 'amount_centavos' => 5000, 'spent_on' => today()];
    }
}
