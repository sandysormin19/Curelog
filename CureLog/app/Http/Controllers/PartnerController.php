<?php

namespace App\Http\Controllers;

use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\HealthProvider;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Mitra hanya mengajukan data. Validasi tetap oleh admin/apoteker, sehingga
 * perubahan harga atau listing tidak tampil ke pengguna sebelum diperiksa.
 */
class PartnerController extends Controller
{
    private const DOUBLE_SUBMIT_SECONDS = 5;

    public function index(Request $request)
    {
        $pharmacy = $request->user()->partnerPharmacy;
        $provider = $request->user()->partnerProvider;

        return view('partner.index', [
            'pharmacy' => $pharmacy,
            'provider' => $provider,
            'prices' => $pharmacy
                ? $pharmacy->prices()->with('drug')->latest('updated_at')->orderByDesc('id')->get()
                : collect(),
            'drugs' => $pharmacy ? Drug::query()->orderBy('name')->orderBy('dosage')->get() : collect(),
            'orders' => $pharmacy
                ? Order::query()->where('pharmacy_id', $pharmacy->id)->latest()->orderByDesc('id')->take(30)->get()
                : collect(),
            'payments' => $provider
                ? $provider->listingPayments()->latest()->orderByDesc('id')->take(12)->get()
                : collect(),
        ]);
    }

    public function savePrice(Request $request): RedirectResponse
    {
        $pharmacy = $request->user()->partnerPharmacy;

        abort_unless($pharmacy, 403);

        $validated = $request->validate(
            [
                'drug_id' => ['required', 'integer', 'exists:drugs,id'],
                'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            ],
            [
                'drug_id.required' => 'Obat wajib dipilih.',
                'drug_id.exists' => 'Obat tidak ditemukan.',
                'price.required' => 'Harga wajib diisi.',
                'price.integer' => 'Harga harus berupa angka bulat tanpa titik.',
                'price.min' => 'Harga minimal Rp 1.',
                'price.max' => 'Harga maksimal Rp 100.000.000.',
            ]
        );

        $price = DrugPrice::firstOrNew(['drug_id' => $validated['drug_id'], 'pharmacy_id' => $pharmacy->id]);
        $price->price = $validated['price'];

        if ($price->isDirty()) {
            $price->forceFill(['validated_at' => null, 'validated_by' => null]);
        }

        $price->save();

        return redirect()
            ->route('partner.index')
            ->with('success', 'Harga dikirim dan menunggu validasi apoteker.');
    }

    public function completeOrder(Request $request, int $order): RedirectResponse
    {
        $pharmacy = $request->user()->partnerPharmacy;

        abort_unless($pharmacy, 403);

        Order::query()
            ->where('pharmacy_id', $pharmacy->id)
            ->where('status', Order::PLACED)
            ->findOrFail($order)
            ->forceFill(['status' => Order::COMPLETED])
            ->save();

        return redirect()->route('partner.index')->with('success', 'Pesanan ditandai selesai.');
    }

    public function updateListing(Request $request): RedirectResponse
    {
        $provider = $request->user()->partnerProvider;

        abort_unless($provider, 403);

        $provider->fill($request->validate(
            [
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', Rule::in(array_keys(HealthProvider::TYPES))],
                'specialty' => ['required', 'string', 'max:100'],
                'address' => ['required', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:30'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            ],
            [
                'name.required' => 'Nama wajib diisi.',
                'type.required' => 'Jenis wajib dipilih.',
                'type.in' => 'Jenis tidak valid.',
                'specialty.required' => 'Spesialisasi wajib diisi.',
                'address.required' => 'Alamat wajib diisi.',
                'city.required' => 'Kota wajib diisi.',
                'latitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
                'longitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
                'latitude.between' => 'Latitude tidak valid.',
                'longitude.between' => 'Longitude tidak valid.',
            ]
        ));

        if ($provider->isDirty()) {
            $provider->forceFill(['validated_at' => null, 'validated_by' => null]);
        }

        $provider->save();

        return redirect()
            ->route('partner.index')
            ->with('success', 'Data disimpan. Perubahan tampil setelah divalidasi admin.');
    }

    /**
     * Pembayaran simulasi. Masa aktif diperpanjang dari tanggal berakhir jika masih aktif.
     */
    public function sponsor(Request $request): RedirectResponse
    {
        $provider = $request->user()->partnerProvider;

        abort_unless($provider, 403);

        if (! $provider->validated_at) {
            return redirect()
                ->route('partner.index')
                ->withErrors(['listing' => 'Listing berbayar baru bisa dibeli setelah data divalidasi admin.']);
        }

        $paid = DB::transaction(function () use ($provider, $request) {
            $provider = HealthProvider::query()->lockForUpdate()->findOrFail($provider->id);

            $isDoubleSubmit = $provider->listingPayments()
                ->where('created_at', '>', now()->subSeconds(self::DOUBLE_SUBMIT_SECONDS))
                ->exists();

            if ($isDoubleSubmit) {
                return false;
            }

            $start = $provider->sponsored_until?->isFuture() ? $provider->sponsored_until : now();
            $end = $start->copy()->addDays(config('curelog.listing.days'));

            $provider->forceFill(['sponsored_until' => $end])->save();

            $provider->listingPayments()->create([
                'user_id' => $request->user()->id,
                'amount' => config('curelog.listing.price'),
                'period_end' => $end,
            ]);

            return true;
        });

        return redirect()->route('partner.index')->with(
            'success',
            $paid ? 'Simulasi pembayaran berhasil. Listing berbayar aktif.' : 'Pembayaran sudah tercatat.'
        );
    }
}
