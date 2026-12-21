<?php

namespace Database\Factories;

use App\Models\Association;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssociationMemberFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'association_id' => Association::factory()];
    }
}
