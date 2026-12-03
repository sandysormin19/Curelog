<?php

namespace App\Support;

class Geo
{
    private const EARTH_RADIUS_KM = 6371;

    /**
     * Jarak garis lurus (rumus haversine), bukan jarak tempuh di jalan.
     */
    public static function distanceKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return self::EARTH_RADIUS_KM * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Mengambil koordinat pengguna dari query, atau null jika tidak lengkap atau tidak valid.
     * Koordinat ini tidak pernah disimpan.
     *
     * @return array{0: float, 1: float}|null
     */
    public static function fromRequest(array $filters): ?array
    {
        if (! isset($filters['lat'], $filters['lng'])) {
            return null;
        }

        return [(float) $filters['lat'], (float) $filters['lng']];
    }
}
