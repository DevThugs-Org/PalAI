<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AssociationFactory extends Factory
{
    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'municipality' => fake()->city(), 'province' => 'Cebu'];
    }
}
