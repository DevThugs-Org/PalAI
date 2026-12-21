<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class FarmFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'name' => fake()->unique()->word(), 'area_ha' => 2, 'latitude' => 10, 'longitude' => 123, 'status' => 'draft'];
    }
}
