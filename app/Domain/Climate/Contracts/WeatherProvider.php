<?php

namespace App\Domain\Climate\Contracts;

use App\Domain\Climate\ValueObjects\WeatherSnapshot;

interface WeatherProvider
{
    public function current(float $latitude, float $longitude): WeatherSnapshot;
}
