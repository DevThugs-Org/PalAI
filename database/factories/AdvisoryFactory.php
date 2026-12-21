<?php

namespace Database\Factories;

use App\Models\DiseaseAssessment;
use Illuminate\Database\Eloquent\Factories\Factory;

class AdvisoryFactory extends Factory
{
    public function definition(): array
    {
        return ['disease_assessment_id' => DiseaseAssessment::factory(), 'template_key' => 'uncertain', 'template_version' => 1, 'severity' => 'unknown'];
    }
}
