<?php

namespace App\Jobs;

use App\Services\DiseaseAssessmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessDiseaseAssessment implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public int $assessmentId) {}

    public function handle(DiseaseAssessmentService $service): void
    {
        $service->process($this->assessmentId);
    }

    public function failed(?\Throwable $exception): void
    {
        app(DiseaseAssessmentService::class)->fail($this->assessmentId);
    }
}
