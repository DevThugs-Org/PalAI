<?php

namespace App\Providers;

use App\Domain\Climate\Contracts\WeatherProvider;
use App\Domain\CropHealth\Contracts\DiseaseClassifier;
use App\Domain\Oversight\Contracts\AuditableEvent;
use App\Services\AuditLogService;
use App\Services\Clients\HttpDiseaseClassifier;
use App\Services\Clients\HttpWeatherProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public $bindings = [WeatherProvider::class => HttpWeatherProvider::class, DiseaseClassifier::class => HttpDiseaseClassifier::class];

    public function boot(): void
    {
        Event::listen(AuditableEvent::class, [AuditLogService::class, 'handle']);
    }
}
