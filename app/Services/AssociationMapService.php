<?php

namespace App\Services;

use App\Domain\Farming\ValueObjects\Boundary;

/**
 * Projects recorded GeoJSON boundaries and coordinates into one to-scale SVG canvas.
 * It only draws what farmers recorded. It is not imagery.
 */
class AssociationMapService
{
    private const METRES_PER_DEGREE = 111195;

    /** @param  iterable<array{boundary: ?array, latitude: mixed, longitude: mixed}>  $shapes */
    public function project(iterable $shapes, int $width = 640, int $height = 340, int $padding = 34): ?array
    {
        $items = [];
        foreach ($shapes as $shape) {
            $ring = $this->ring($shape['boundary'] ?? null);
            $point = $this->point($shape['latitude'] ?? null, $shape['longitude'] ?? null);
            $points = $ring ?? ($point === null ? null : [$point]);
            if ($points !== null) {
                $items[] = ['points' => $points, 'polygon' => $ring !== null] + $shape;
            }
        }
        if ($items === []) {
            return null;
        }

        $all = array_merge(...array_column($items, 'points'));
        [$west, $east] = [min(array_column($all, 0)), max(array_column($all, 0))];
        [$south, $north] = [min(array_column($all, 1)), max(array_column($all, 1))];
        $x = self::METRES_PER_DEGREE * max(0.01, cos(deg2rad(($south + $north) / 2)));
        $y = self::METRES_PER_DEGREE;
        // The 60 m floor stops a single point from producing an infinite scale.
        $scale = min(($width - 2 * $padding) / max(60, ($east - $west) * $x), ($height - 2 * $padding) / max(60, ($north - $south) * $y));

        foreach ($items as &$item) {
            $pixels = array_map(fn ($p) => [
                round($width / 2 + ($p[0] - ($west + $east) / 2) * $x * $scale, 1),
                round($height / 2 - ($p[1] - ($south + $north) / 2) * $y * $scale, 1),
            ], $item['points']);
            $item['svg'] = implode(' ', array_map(fn ($p) => $p[0].','.$p[1], $pixels));
            $item['x'] = round((min(array_column($pixels, 0)) + max(array_column($pixels, 0))) / 2, 1);
            $item['y'] = round((min(array_column($pixels, 1)) + max(array_column($pixels, 1))) / 2, 1);
            unset($item['points']);
        }
        unset($item);

        $metres = $this->roundDistance(110 / $scale);

        return ['width' => $width, 'height' => $height, 'items' => $items, 'bar' => round($metres * $scale, 1), 'distance' => $metres >= 1000 ? ($metres / 1000).' km' : $metres.' m'];
    }

    /** GeoJSON geometry in longitude, latitude order: the recorded boundary, or a point when there is none. */
    public function geometry(?array $boundary, mixed $latitude, mixed $longitude): ?array
    {
        if ($ring = $this->ring($boundary)) {
            return ['type' => 'Polygon', 'coordinates' => [$ring]];
        }

        $point = $this->point($latitude, $longitude);

        return $point === null ? null : ['type' => 'Point', 'coordinates' => $point];
    }

    /** Tile layers that are fully configured. A provider layer needs its attribution and any key its address uses. */
    public function layers(): array
    {
        return collect(config('maps.layers'))->map(function (array $layer) {
            $url = $layer['url'] ?? null;
            $key = $layer['key'] ?? null;
            if (blank($url) || blank($layer['attribution'] ?? null) || (str_contains($url, '{key}') && blank($key))) {
                return null;
            }
            $fill = fn (string $address) => str_replace('{key}', rawurlencode((string) $key), $address);

            return [
                'url' => $fill($url), 'metadata' => isset($layer['metadata']) ? $fill($layer['metadata']) : null,
                'attribution' => $layer['attribution'], 'maxZoom' => $layer['max_zoom'],
                'tileSize' => $layer['tile_size'] ?? 256, 'logo' => $layer['logo'] ?? false,
            ];
        })->filter()->all();
    }

    /** The layer shown first: the configured default, or the first one available. */
    public function defaultLayer(): ?string
    {
        $layers = $this->layers();

        return isset($layers[config('maps.default')]) ? config('maps.default') : array_key_first($layers);
    }

    public function area(?array $boundary): ?float
    {
        if ($boundary === null || ! is_array($boundary['coordinates'] ?? null)) {
            return null;
        }
        try {
            return (new Boundary($boundary))->areaHa();
        } catch (\InvalidArgumentException) {
            return null; // Unusable historical geometry is never presented as an area.
        }
    }

    private function ring(?array $boundary): ?array
    {
        if ($boundary === null || ! is_array($boundary['coordinates'] ?? null)) {
            return null;
        }
        try {
            return (new Boundary($boundary))->points;
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /** Invalid legacy coordinates must not become fabricated zero points or break the map. */
    private function point(mixed $latitude, mixed $longitude): ?array
    {
        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            return null;
        }
        $latitude = (float) $latitude;
        $longitude = (float) $longitude;
        if (! is_finite($latitude) || ! is_finite($longitude) || abs($latitude) > 90 || abs($longitude) > 180) {
            return null;
        }

        return [$longitude, $latitude];
    }

    private function roundDistance(float $metres): int
    {
        $power = 10 ** floor(log10(max(1, $metres)));
        foreach ([5, 2, 1] as $step) {
            if ($step * $power <= $metres) {
                return (int) ($step * $power);
            }
        }

        return 1;
    }
}
