<?php

namespace App\Domain\Farming\Rules;

final class HarvestDateRule
{
    public static function valid(string $date, string $start, ?string $end, string $today): bool
    {
        return $date >= $start && $date <= $today && (! $end || $date <= $end);
    }
}
