<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AssistanceProgramFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->sentence(), 'description' => fake()->text(), 'eligibility' => 'All farmers', 'opens_on' => today(), 'closes_on' => today()->addWeek()];
    }
}
