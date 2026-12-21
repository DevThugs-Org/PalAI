<?php

namespace Database\Factories;

use App\Models\FarmActivity;
use Illuminate\Database\Eloquent\Factories\Factory;

class InputRecordFactory extends Factory
{
    public function definition(): array
    {
        return ['farm_activity_id' => FarmActivity::factory(), 'category' => 'seed', 'name' => 'Rice', 'quantity' => 1, 'unit' => 'kg'];
    }
}
