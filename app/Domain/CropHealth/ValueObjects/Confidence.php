<?php

namespace App\Domain\CropHealth\ValueObjects;

final readonly class Confidence
{
    public function __construct(public float $value)
    {
        if (! is_finite($value) || $value < 0 || $value > 1) {
            throw new \InvalidArgumentException;
        }
    }

    public function uncertain(): bool
    {
        return $this->value < 0.8;
    }
}
