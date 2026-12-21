<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class InfoMaterialFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(), 'category' => 'Rice', 'locale' => 'en', 'author_id' => User::factory(), 'body' => fake()->text()];
    }
}
