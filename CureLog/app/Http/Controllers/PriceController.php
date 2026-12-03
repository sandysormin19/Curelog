<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\Pharmacy;
use App\Support\Geo;
use Illuminate\Http\Request;

class PriceController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);
        $scope = $this->priceScope($filters['city']);

        $drugs = Drug::query()
            ->whereHas('prices', $scope)
            ->when($filters['q'] !== '', fn ($query) => $query->whereLike('name', '%'.$filters['q'].'%'))
            ->withMin(['prices as lowest_price' => $scope], 'price')
            ->withAvg(['prices as average_price' => $scope], 'price')
            ->withCount(['prices as price_count' => $scope])
            ->orderBy('name')
            ->orderBy('dosage')
            ->paginate(20)
            ->withQueryString();

        return view('prices.index', [
            'drugs' => $drugs,
            'q' => $filters['q'],
            'city' => $filters['city'],
            'cities' => $this->cities(),
        ]);
    }

    public function show(Request $request, Drug $drug)
    {
        $filters = $this->filters($request);

        $prices = $drug->prices()
            ->where($this->priceScope($filters['city']))
            ->with('pharmacy')
            ->orderBy('price')
            ->get();

        $coordinates = Geo::fromRequest($filters);

        if ($coordinates) {
            $prices = $this->sortByDistance($prices, $coordinates);
        }

        return view('prices.show', [
            'near' => $coordinates !== null,
            'drug' => $drug,
            'prices' => $prices,
            'average' => $prices->isEmpty() ? null : (int) round($prices->avg('price')),
            'lowest' => $prices->min('price'),
            'highest' => $prices->max('price'),
            'city' => $filters['city'],
            'cities' => $this->cities(),
        ]);
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        return [
            'q' => trim($validated['q'] ?? ''),
            'city' => $validated['city'] ?? '',
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
        ];
    }

    /**
     * Apotek tanpa koordinat ditaruh paling bawah, karena jaraknya tidak diketahui.
     */
    private function sortByDistance($prices, array $coordinates)
    {
        return $prices
            ->each(function ($price) use ($coordinates) {
                $pharmacy = $price->pharmacy;

                $price->distance_km = $pharmacy->latitude !== null && $pharmacy->longitude !== null
                    ? Geo::distanceKm($coordinates[0], $coordinates[1], (float) $pharmacy->latitude, (float) $pharmacy->longitude)
                    : null;
            })
            ->sortBy(fn ($price) => $price->distance_km ?? INF)
            ->values();
    }

    /**
     * Pengguna hanya melihat harga yang sudah divalidasi admin/apoteker.
     */
    private function priceScope(string $city): callable
    {
        return function ($query) use ($city) {
            $query->whereNotNull('validated_at')
                ->when($city !== '', fn ($inner) => $inner->whereHas(
                    'pharmacy',
                    fn ($pharmacy) => $pharmacy->where('city', $city)
                ));
        };
    }

    private function cities()
    {
        return Pharmacy::query()
            ->whereHas('prices', fn ($query) => $query->validated())
            ->distinct()
            ->orderBy('city')
            ->pluck('city');
    }
}
