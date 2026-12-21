<?php

namespace App\Domain\Climate\ValueObjects;

final readonly class WeatherSnapshot
{
    public function __construct(public float $temperatureC, public \DateTimeImmutable $observedAt)
    {
        if (! is_finite($temperatureC)) {
            throw new \InvalidArgumentException;
        }
    }
}
