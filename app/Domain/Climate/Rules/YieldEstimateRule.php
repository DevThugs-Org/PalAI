<?php

namespace App\Domain\Climate\Rules;

class YieldEstimateRule
{
    public function mean(array $totals): ?float
    {
        return count($totals) >= 3 ? array_sum($totals) / count($totals) : null;
    }
}
