<?php

namespace App\Services;

use App\Domain\Climate\Contracts\WeatherProvider;
use App\Domain\Climate\ValueObjects\WeatherSnapshot;
use App\Models\Farm;
use Illuminate\Support\Facades\Cache;

class WeatherService
{
    public function __construct(private WeatherProvider $provider) {}

    public function current(Farm $farm): ?WeatherSnapshot
    {
        if ($farm->latitude === null || $farm->longitude === null) {
            return null;
        }
        $lat = round((float) $farm->latitude, 2);
        $lon = round((float) $farm->longitude, 2);
        $key = "weather:$lat:$lon";

        return Cache::remember($key, 900, function () use ($key, $lat, $lon) {
            try {
                $snapshot = $this->provider->current($lat, $lon);
            } catch (\Exception) {
                return Cache::get($key.':last');
            }
            Cache::put($key.':last', $snapshot, 86400);

            return $snapshot;
        });
    }
}
