<?php

namespace App\Services;

use App\Domain\Climate\Rules\YieldEstimateRule;
use App\Models\CropSeason;
use App\Models\Expense;
use App\Models\Farm;
use App\Models\Harvest;

class ForecastService
{
    public function __construct(private YieldEstimateRule $rule) {}

    public function estimate(Farm $farm): array
    {
        $seasons = CropSeason::whereHas('farmPlot', fn ($q) => $q->where('farm_id', $farm->id))->where('status', 'harvested')->whereDate('ended_on', '<=', today())->select('id');
        $result = [];
        foreach (['kg' => [Harvest::class, 'quantity_kg'], 'centavos' => [Expense::class, 'amount_centavos']] as $key => [$model,$field]) {
            $totals = $model::whereIn('crop_season_id', $seasons)->groupBy('crop_season_id')->selectRaw("SUM($field) as total")->pluck('total')->all();
            $result[$key] = ['mean' => $this->rule->mean($totals), 'count' => count($totals)];
        }

        return $result;
    }
}
