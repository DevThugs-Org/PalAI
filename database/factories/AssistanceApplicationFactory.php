<?php

namespace Database\Factories;

use App\Models\AssistanceProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssistanceApplicationFactory extends Factory
{
    public function definition(): array
    {
        return ['assistance_program_id' => AssistanceProgram::factory(), 'user_id' => User::factory(), 'details' => ['statement' => 'Seed replacement']];
    }
}
