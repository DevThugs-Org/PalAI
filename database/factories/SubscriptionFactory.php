<?php

namespace Database\Factories;

use App\Models\Association;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubscriptionFactory extends Factory
{
    public function definition(): array
    {
        return ['association_id' => Association::factory(), 'starts_on' => today(), 'ends_on' => today()->addMonth(), 'plan' => 'Monthly', 'price_centavos' => 10000, 'payment_reference' => fake()->unique()->uuid()];
    }
}
