<?php

namespace App\Domain\CropHealth\ValueObjects;

use App\Domain\CropHealth\Enums\DiseaseLabel;

final readonly class ClassificationResult
{
    public function __construct(public DiseaseLabel $label, public Confidence $confidence, public string $modelVersion)
    {
        if (! preg_match('/^[a-zA-Z0-9_.-]{1,100}$/D', $modelVersion)) {
            throw new \InvalidArgumentException;
        }
    }
}
