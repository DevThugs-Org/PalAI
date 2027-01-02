<?php

namespace App\Providers;

use App\Domain\Climate\Contracts\WeatherProvider;
use App\Domain\CropHealth\Contracts\DiseaseClassifier;
use App\Domain\Oversight\Contracts\AuditableEvent;
use App\Services\AuditLogService;
use App\Services\Clients\HttpDiseaseClassifier;
use App\Services\Clients\HttpWeatherProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public $bindings = [WeatherProvider::class => HttpWeatherProvider::class, DiseaseClassifier::class => HttpDiseaseClassifier::class];

    public function boot(): void
    {
        auth()->guard('web')->setRememberDuration(20160);
        foreach (['login.store' => [5, 30], 'register.store' => [3, 5], 'password.email' => [3, 5], 'password.update' => [5, 20]] as $name => [$identity,$ip]) {
            RateLimiter::for($name, function ($request) use ($name, $identity, $ip) {
                $key = $name.hash('sha256', mb_strtolower(trim(is_string($request->input('email')) ? $request->input('email') : '')));

                return [
                    Limit::perMinute($ip)->by($name.$request->ip()),
                    $identity === 3 ? Limit::perHour($identity)->by($key) : Limit::perMinute($identity)->by($key.$request->ip()),
                ];
            });
        }
        RateLimiter::for('verify-send', fn ($request) => [
            Limit::perMinute(1)->by('minute'.$request->user()->id),
            Limit::perHour(5)->by('hour'.$request->user()->id),
        ]);
        Event::listen(AuditableEvent::class, [AuditLogService::class, 'handle']);
    }
}
