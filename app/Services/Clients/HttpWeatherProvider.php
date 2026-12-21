<?php

namespace App\Services\Clients;

use App\Domain\Climate\Contracts\WeatherProvider;
use App\Domain\Climate\ValueObjects\WeatherSnapshot;
use Illuminate\Support\Facades\Http;

class HttpWeatherProvider implements WeatherProvider
{
    public function current(float $latitude, float $longitude): WeatherSnapshot
    {
        $url = config('services.weather.url');
        if (! $url) {
            throw new \RuntimeException;
        }
        $request = Http::timeout(5)->withoutRedirecting();
        if ($token = config('services.weather.token')) {
            $request->withToken($token);
        }
        $r = $request->get($url, compact('latitude', 'longitude'));
        if (! $r->ok() || ! is_numeric($r->json('temperature_c')) || ! is_string($r->json('observed_at')) || ! preg_match('/^\d{4}-\d\d-\d\dT/', $r->json('observed_at'))) {
            throw new \UnexpectedValueException;
        }

        return new WeatherSnapshot((float) $r->json('temperature_c'), new \DateTimeImmutable($r->json('observed_at')));
    }
}
