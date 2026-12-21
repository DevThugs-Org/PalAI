<?php

namespace App\Domain\Assistance\Rules;

use DateTimeInterface;

final class ProgramOpenRule
{
    public static function includes(DateTimeInterface $opens, DateTimeInterface $closes, DateTimeInterface $date): bool
    {
        return $opens <= $date && $date <= $closes;
    }
}
