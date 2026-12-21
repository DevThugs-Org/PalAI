<?php

namespace App\Domain\CropHealth\Contracts;

use App\Domain\CropHealth\ValueObjects\ClassificationResult;

interface DiseaseClassifier
{
    public function classify(string $jpeg): ClassificationResult;
}
