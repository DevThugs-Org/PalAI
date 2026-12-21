<?php

namespace Database\Factories;

use App\Models\CropSeason;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class DiseaseAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return ['requested_by' => User::factory(), 'crop_season_id' => CropSeason::factory(), 'image_path' => fake()->uuid().'.jpg'];
    }
}
