<?php

namespace App\Domain\Farming\Rules;

use App\Domain\Farming\ValueObjects\Area;

final class PlotAreaRule
{
    public static function fits(Area $farm, iterable $plots): bool
    {
        $left = $farm->units;
        foreach ($plots as $plot) {
            $left -= (new Area($plot))->units;
        }

        return $left >= 0;
    }
}
