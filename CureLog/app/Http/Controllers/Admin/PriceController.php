<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\DrugPrice;
use App\Models\Pharmacy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PriceController extends Controller
{
    public function index(Request $request)
    {
        $pendingOnly = $request->query('status') === 'pending';

        return view('admin.prices.index', [
            'prices' => DrugPrice::query()
                ->with(['drug', 'pharmacy', 'validator'])
                ->when($pendingOnly, fn ($query) => $query->whereNull('validated_at'))
                // Harga yang menunggu validasi tampil paling atas.
                ->orderByRaw('validated_at IS NULL DESC')
                ->latest('updated_at')
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString(),
            'pendingCount' => DrugPrice::query()->whereNull('validated_at')->count(),
            'pendingOnly' => $pendingOnly,
        ]);
    }

    public function create()
    {
        return $this->form(new DrugPrice);
    }

    public function store(Request $request)
    {
        DrugPrice::create($this->validated($request));

        return redirect()
            ->route('admin.prices.index')
            ->with('success', 'Harga disimpan. Validasi harga agar tampil ke pengguna.');
    }

    public function edit(DrugPrice $price)
    {
        return $this->form($price);
    }

    public function update(Request $request, DrugPrice $price)
    {
        $price->fill($this->validated($request, $price));

        // Harga yang berubah harus diperiksa ulang sebelum tampil lagi.
        if ($price->isDirty()) {
            $price->forceFill(['validated_at' => null, 'validated_by' => null]);
        }

        $price->save();

        return redirect()
            ->route('admin.prices.index')
            ->with('success', 'Harga diperbarui.');
    }

    public function validatePrice(Request $request, DrugPrice $price)
    {
        $price->forceFill([
            'validated_at' => now(),
            'validated_by' => $request->user()->id,
        ])->save();

        return redirect()
            ->route('admin.prices.index')
            ->with('success', 'Harga divalidasi dan kini tampil ke pengguna.');
    }

    public function destroy(DrugPrice $price)
    {
        $price->delete();

        return redirect()->route('admin.prices.index')->with('success', 'Harga berhasil dihapus.');
    }

    private function form(DrugPrice $price)
    {
        return view('admin.prices.form', [
            'price' => $price,
            'drugs' => Drug::query()->orderBy('name')->orderBy('dosage')->get(),
            'pharmacies' => Pharmacy::query()->orderBy('city')->orderBy('name')->get(),
        ]);
    }

    private function validated(Request $request, ?DrugPrice $price = null): array
    {
        return $request->validate(
            [
                'drug_id' => [
                    'required',
                    'integer',
                    'exists:drugs,id',
                    Rule::unique('drug_prices')
                        ->where('pharmacy_id', $request->input('pharmacy_id'))
                        ->ignore($price?->id),
                ],
                'pharmacy_id' => ['required', 'integer', 'exists:pharmacies,id'],
                'price' => ['required', 'integer', 'min:1', 'max:100000000'],
            ],
            [
                'drug_id.required' => 'Obat wajib dipilih.',
                'drug_id.exists' => 'Obat tidak ditemukan.',
                'drug_id.unique' => 'Harga obat ini di apotek tersebut sudah ada. Ubah data yang sudah ada.',
                'pharmacy_id.required' => 'Apotek wajib dipilih.',
                'pharmacy_id.exists' => 'Apotek tidak ditemukan.',
                'price.required' => 'Harga wajib diisi.',
                'price.integer' => 'Harga harus berupa angka bulat tanpa titik.',
                'price.min' => 'Harga minimal Rp 1.',
                'price.max' => 'Harga maksimal Rp 100.000.000.',
            ]
        );
    }
}
