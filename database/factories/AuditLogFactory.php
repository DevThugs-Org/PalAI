<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return ['subject_type' => 'User', 'subject_id' => 1, 'action' => 'UserSignedIn'];
    }
}
