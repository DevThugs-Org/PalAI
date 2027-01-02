<?php

namespace App\Services;

use App\Models\Association;

/** Map data for associations. Farm positions are never included. */
class AssociationMap
{
    public static function token(): ?string
    {
        $token = config('services.mapbox.token');

        // Only public tokens may reach the browser.
        return is_string($token) && str_starts_with($token, 'pk.') ? $token : null;
    }

    public static function place(Association $item): string
    {
        return implode(', ', array_filter([$item->address, $item->municipality, $item->province], 'filled'));
    }

    /** Still satellite map, 2:1 or a wide 3:1, with the attribution Mapbox requires. The page draws the pin at its center. */
    public static function still(Association $item, bool $wide = false): ?string
    {
        $token = self::token();
        if (! $token || ! $item->located()) {
            return null;
        }
        $at = (float) $item->longitude.','.(float) $item->latitude.($wide ? ',14/1200x400' : ',13/480x240');

        return "https://api.mapbox.com/styles/v1/mapbox/satellite-streets-v12/static/$at@2x?access_token=".rawurlencode($token);
    }

    public static function directions(Association $item): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.(float) $item->latitude.','.(float) $item->longitude;
    }

    public static function point(Association $item, string $url): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'place' => self::place($item),
            'contact' => $item->contact,
            'members' => (int) $item->members_count,
            'lat' => (float) $item->latitude,
            'lng' => (float) $item->longitude,
            'note' => self::note($item),
            'url' => $url,
            'directions' => self::directions($item),
        ];
    }

    public static function note(Association $item): ?string
    {
        return match (true) {
            ! $item->located() => __('admin.map.none'),
            (bool) $item->location_confirmed => null,
            blank($item->address) => __('admin.map.no_barangay'),
            default => __('admin.map.approximate'),
        };
    }
}
