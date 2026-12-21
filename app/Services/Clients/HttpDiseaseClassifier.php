<?php

namespace App\Services\Clients;

use App\Domain\CropHealth\Contracts\DiseaseClassifier;
use App\Domain\CropHealth\Enums\DiseaseLabel;
use App\Domain\CropHealth\ValueObjects\ClassificationResult;
use App\Domain\CropHealth\ValueObjects\Confidence;
use Illuminate\Support\Facades\Http;

class HttpDiseaseClassifier implements DiseaseClassifier
{
    public function classify(string $jpeg): ClassificationResult
    {
        $url = config('services.inference.url');
        $token = config('services.inference.token');
        if (! $url || ! $token) {
            throw new \RuntimeException('Inference unavailable');
        }
        $r = Http::withoutRedirecting()->timeout(15)->withToken($token)->attach('image', $jpeg, 'image.jpg', ['Content-Type' => 'image/jpeg'])->post(rtrim($url, '/').'/v1/classify');
        $c = $r->json('confidence');
        if (! $r->ok() || ! (is_int($c) || is_float($c)) || ! is_string($r->json('label')) || ! is_string($r->json('model_version'))) {
            throw new \UnexpectedValueException;
        }

        return new ClassificationResult(DiseaseLabel::from($r->json('label')), new Confidence($c), $r->json('model_version'));
    }
}
