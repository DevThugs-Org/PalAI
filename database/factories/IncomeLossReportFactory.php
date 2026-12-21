<?php

namespace Database\Factories;

use App\Models\CropSeason;
use Illuminate\Database\Eloquent\Factories\Factory;

class IncomeLossReportFactory extends Factory
{
    public function definition(): array
    {
        return ['crop_season_id' => CropSeason::factory(), 'user_id' => fn ($data) => CropSeason::findOrFail($data['crop_season_id'])->farmPlot->farm->user_id, 'cause' => 'Storm', 'occurred_on' => today(), 'claimed_centavos' => 12000, 'evidence_path' => 'losses/image.jpg'];
    }
}
