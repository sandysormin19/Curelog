<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DrugController extends Controller
{
    public function index()
    {
        return view('admin.drugs.index', [
            'drugs' => Drug::query()->withCount('prices')->orderBy('name')->orderBy('dosage')->paginate(30),
        ]);
    }

    public function create()
    {
        return view('admin.drugs.form', ['drug' => new Drug]);
    }

    public function store(Request $request)
    {
        Drug::create($this->validated($request));

        return redirect()->route('admin.drugs.index')->with('success', 'Obat berhasil ditambahkan.');
    }

    public function edit(Drug $drug)
    {
        return view('admin.drugs.form', compact('drug'));
    }

    public function update(Request $request, Drug $drug)
    {
        $drug->update($this->validated($request, $drug));

        return redirect()->route('admin.drugs.index')->with('success', 'Obat berhasil diperbarui.');
    }

    public function destroy(Drug $drug)
    {
        $drug->delete();

        return redirect()->route('admin.drugs.index')->with('success', 'Obat beserta harganya berhasil dihapus.');
    }

    private function validated(Request $request, ?Drug $drug = null): array
    {
        $data = $request->validate(
            [
                'name' => [
                    'required',
                    'string',
                    'max:100',
                    Rule::unique('drugs')
                        ->where('dosage', $request->input('dosage'))
                        ->where('package', $request->input('package'))
                        ->ignore($drug?->id),
                ],
                'dosage' => ['required', 'string', 'max:50'],
                'package' => ['required', 'string', 'max:100'],
                'min_age' => ['nullable', 'integer', 'between:0,120'],
                'avoid_conditions' => ['nullable', 'string', 'max:500'],
                'usage_note' => ['nullable', 'string', 'max:500'],
            ],
            [
                'name.required' => 'Nama obat wajib diisi.',
                'name.max' => 'Nama obat maksimal 100 karakter.',
                'name.unique' => 'Obat dengan dosis dan kemasan yang sama sudah ada.',
                'dosage.required' => 'Dosis wajib diisi.',
                'dosage.max' => 'Dosis maksimal 50 karakter.',
                'package.required' => 'Kemasan wajib diisi.',
                'package.max' => 'Kemasan maksimal 100 karakter.',
                'min_age.integer' => 'Usia minimal harus berupa angka.',
                'min_age.between' => 'Usia minimal harus antara 0 dan 120.',
                'avoid_conditions.max' => 'Kondisi yang dihindari maksimal 500 karakter.',
                'usage_note.max' => 'Catatan penggunaan maksimal 500 karakter.',
            ]
        );

        $data['is_otc'] = $request->boolean('is_otc');

        return $data;
    }
}
