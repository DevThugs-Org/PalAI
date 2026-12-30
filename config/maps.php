<?php

/*
| Browser map tiles for the association portal. Anything here is sent to the browser,
| so a provider key must be a public key restricted to this site's address.
|
| MAP_PROVIDER=maptiler  MapTiler Satellite and Hybrid, using MAP_SATELLITE_KEY.
| MAP_PROVIDER=custom    Another accepted provider, using the MAP_SATELLITE_* template.
|
| The street layer needs no key and is the backup when imagery cannot load. Without any
| layer, the portal draws recorded boundaries locally.
*/
$maptiler = env('MAP_PROVIDER') === 'maptiler';
$metadata = 'https://api.maptiler.com/%s/tiles.json?key={key}';
$credit = '<a href="https://www.maptiler.com/copyright/" target="_blank" rel="noopener">&copy; MapTiler</a> <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">&copy; OpenStreetMap contributors</a>';

return [
    'default' => env('MAP_DEFAULT_LAYER', 'satellite'),
    'layers' => [
        'satellite' => $maptiler ? [
            'url' => 'https://api.maptiler.com/tiles/satellite-v2/{z}/{x}/{y}.jpg?key={key}',
            'metadata' => sprintf($metadata, 'tiles/satellite-v2'),
            'key' => env('MAP_SATELLITE_KEY'),
            'attribution' => $credit,
            'max_zoom' => 22,
            'tile_size' => 512,
            'logo' => true,
        ] : [
            'url' => env('MAP_SATELLITE_URL'),
            'key' => env('MAP_SATELLITE_KEY'),
            'attribution' => env('MAP_SATELLITE_ATTRIBUTION'),
            'max_zoom' => (int) env('MAP_SATELLITE_MAX_ZOOM', 19),
        ],
        'hybrid' => $maptiler ? [
            'url' => 'https://api.maptiler.com/maps/hybrid-v4/{z}/{x}/{y}.jpg?key={key}',
            'metadata' => sprintf($metadata, 'maps/hybrid-v4'),
            'key' => env('MAP_SATELLITE_KEY'),
            'attribution' => $credit,
            'max_zoom' => 22,
            'tile_size' => 512,
            'logo' => true,
        ] : [],
        'street' => [
            'url' => env('MAP_STREET_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
            'attribution' => env('MAP_STREET_ATTRIBUTION', '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'),
            'max_zoom' => (int) env('MAP_STREET_MAX_ZOOM', 19),
        ],
    ],
];
