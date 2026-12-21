<?php

namespace App\Domain\Billing\Rules;

final class PeriodOverlapRule
{
    public static function overlaps(string $start, string $end, string $otherStart, string $otherEnd): bool
    {
        return $start <= $otherEnd && $otherStart <= $end;
    }
}
