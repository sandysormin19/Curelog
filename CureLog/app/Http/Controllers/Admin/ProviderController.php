<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthProvider;
use App\Services\PartnerAccounts;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProviderController extends Controller
{
    public function __construct(private PartnerAccounts $partners)
    {
    }

    public function index()
    {
        return view('admin.providers.index', [
            'providers' => HealthProvider::query()
                ->with('validator')
                ->orderByRaw('validated_at IS NULL DESC')
                ->orderBy('name')
                ->paginate(30),
        ]);
    }

    public function create()
    {
        return view('admin.providers.form', ['provider' => new HealthProvider(['type' => 'doctor'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $provider = HealthProvider::create($data);
        $this->partners->assign('partner_provider_id', $provider->id, $data['partner_email'] ?? null);

        return redirect()
            ->route('admin.providers.index')
            ->with('success', 'Data disimpan. Validasi agar tampil ke pengguna.');
    }

    public function edit(HealthProvider $provider)
    {
        return view('admin.providers.form', compact('provider'));
    }

    public function update(Request $request, HealthProvider $provider)
    {
        $data = $this->validated($request);
        $provider->fill($data);
        $this->partners->assign('partner_provider_id', $provider->id, $data['partner_email'] ?? null);

        if ($provider->isDirty()) {
            $provider->forceFill(['validated_at' => null, 'validated_by' => null]);
        }

        $provider->save();

        return redirect()->route('admin.providers.index')->with('success', 'Data diperbarui.');
    }

    public function validateProvider(Request $request, HealthProvider $provider)
    {
        $provider->forceFill(['validated_at' => now(), 'validated_by' => $request->user()->id])->save();

        return redirect()->route('admin.providers.index')->with('success', 'Data divalidasi dan kini tampil ke pengguna.');
    }

    public function destroy(HealthProvider $provider)
    {
        $provider->delete();

        return redirect()->route('admin.providers.index')->with('success', 'Data berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate(
            [
                'name' => ['required', 'string', 'max:150'],
                'type' => ['required', Rule::in(array_keys(HealthProvider::TYPES))],
                'specialty' => ['required', 'string', 'max:100'],
                'address' => ['required', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:30'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                'partner_email' => ['nullable', 'email', 'exists:users,email'],
            ],
            [
                'name.required' => 'Nama wajib diisi.',
                'name.max' => 'Nama maksimal 150 karakter.',
                'type.required' => 'Jenis wajib dipilih.',
                'type.in' => 'Jenis tidak valid.',
                'specialty.required' => 'Spesialisasi wajib diisi.',
                'specialty.max' => 'Spesialisasi maksimal 100 karakter.',
                'address.required' => 'Alamat wajib diisi.',
                'address.max' => 'Alamat maksimal 255 karakter.',
                'city.required' => 'Kota wajib diisi.',
                'city.max' => 'Kota maksimal 100 karakter.',
                'phone.max' => 'Telepon maksimal 30 karakter.',
                'latitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
                'longitude.required_with' => 'Latitude dan longitude harus diisi bersamaan.',
                'latitude.between' => 'Latitude tidak valid.',
                'longitude.between' => 'Longitude tidak valid.',
                'partner_email.email' => 'Email akun mitra tidak valid.',
                'partner_email.exists' => 'Akun dengan email itu belum terdaftar.',
            ]
        );

        $data['is_sponsored'] = $request->boolean('is_sponsored');

        return $data;
    }
}
