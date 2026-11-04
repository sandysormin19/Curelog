<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Services\PartnerAccounts;
use Illuminate\Http\Request;

class PharmacyController extends Controller
{
    public function __construct(private PartnerAccounts $partners)
    {
    }

    public function index()
    {
        return view('admin.pharmacies.index', [
            'pharmacies' => Pharmacy::query()->withCount('prices')->orderBy('city')->orderBy('name')->paginate(30),
        ]);
    }

    public function create()
    {
        return view('admin.pharmacies.form', ['pharmacy' => new Pharmacy]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $pharmacy = Pharmacy::create($data);
        $this->partners->assign('partner_pharmacy_id', $pharmacy->id, $data['partner_email'] ?? null);

        return redirect()->route('admin.pharmacies.index')->with('success', 'Apotek berhasil ditambahkan.');
    }

    public function edit(Pharmacy $pharmacy)
    {
        return view('admin.pharmacies.form', compact('pharmacy'));
    }

    public function update(Request $request, Pharmacy $pharmacy)
    {
        $data = $this->validated($request);
        $pharmacy->update($data);
        $this->partners->assign('partner_pharmacy_id', $pharmacy->id, $data['partner_email'] ?? null);

        return redirect()->route('admin.pharmacies.index')->with('success', 'Apotek berhasil diperbarui.');
    }

    public function destroy(Pharmacy $pharmacy)
    {
        $pharmacy->delete();

        return redirect()->route('admin.pharmacies.index')->with('success', 'Apotek beserta harganya berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'address' => ['required', 'string', 'max:255'],
                'city' => ['required', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:30'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
                'partner_email' => ['nullable', 'email', 'exists:users,email'],
            ],
            [
                'name.required' => 'Nama apotek wajib diisi.',
                'name.max' => 'Nama apotek maksimal 100 karakter.',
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
    }
}
