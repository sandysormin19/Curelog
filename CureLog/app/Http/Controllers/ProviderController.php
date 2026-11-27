<?php

namespace App\Http\Controllers;

use App\Models\HealthProvider;
use App\Support\Geo;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ProviderController extends Controller
{
    private const PER_PAGE = 20;

    public function index(Request $request)
    {
        $filters = $request->validate([
            'specialty' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $specialty = $filters['specialty'] ?? '';
        $city = $filters['city'] ?? '';
        $coordinates = Geo::fromRequest($filters);

        $query = HealthProvider::query()
            ->validated()
            ->when($specialty !== '', fn ($inner) => $inner->where('specialty', $specialty))
            ->when($city !== '', fn ($inner) => $inner->where('city', $city));

        return view('doctors.index', [
            'providers' => $coordinates
                ? $this->nearest($query, $coordinates, $request)
                : $this->sponsoredFirst($query)->paginate(self::PER_PAGE)->withQueryString(),
            'near' => $coordinates !== null,
            'specialty' => $specialty,
            'city' => $city,
            'specialties' => HealthProvider::query()->validated()->distinct()->orderBy('specialty')->pluck('specialty'),
            'cities' => HealthProvider::query()->validated()->distinct()->orderBy('city')->pluck('city'),
        ]);
    }

    private function sponsoredFirst($query)
    {
        return $query
            ->orderByRaw(
                'CASE WHEN is_sponsored = TRUE OR sponsored_until > ? THEN 0 ELSE 1 END',
                [now()->format('Y-m-d H:i:s')]
            )
            ->orderBy('name');
    }

    /**
     * Saat diurutkan menurut jarak, sponsor tidak didahulukan: pengguna meminta yang terdekat.
     */
    private function nearest($query, array $coordinates, Request $request): LengthAwarePaginator
    {
        $sorted = $query->get()
            ->each(function (HealthProvider $provider) use ($coordinates) {
                $provider->distance_km = $provider->latitude !== null && $provider->longitude !== null
                    ? Geo::distanceKm($coordinates[0], $coordinates[1], (float) $provider->latitude, (float) $provider->longitude)
                    : null;
            })
            ->sortBy(fn (HealthProvider $provider) => $provider->distance_km ?? INF)
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator(
            $sorted->forPage($page, self::PER_PAGE)->values(),
            $sorted->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url()]
        ))->withQueryString();
    }
}
