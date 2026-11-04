<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Models\Symptom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SymptomController extends Controller
{
    public function index()
    {
        return view('admin.symptoms.index', [
            'symptoms' => Symptom::query()
                ->with(['drugs', 'validator'])
                ->orderByRaw('validated_at IS NULL DESC')
                ->orderBy('name')
                ->paginate(30),
        ]);
    }

    public function create()
    {
        return $this->form(new Symptom(['level' => Symptom::SELF_CARE]));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($data) {
            Symptom::create($data)->drugs()->sync($data['drugs'] ?? []);
        });

        return redirect()
            ->route('admin.symptoms.index')
            ->with('success', 'Keluhan disimpan. Validasi agar dipakai untuk saran.');
    }

    public function edit(Symptom $symptom)
    {
        return $this->form($symptom);
    }

    public function update(Request $request, Symptom $symptom)
    {
        $data = $this->validated($request, $symptom);

        DB::transaction(function () use ($symptom, $data) {
            $symptom->fill($data);

            $changes = $symptom->drugs()->sync($data['drugs'] ?? []);
            $drugsChanged = $changes['attached'] || $changes['detached'];

            // Isi medis yang berubah harus diperiksa ulang sebelum dipakai lagi.
            if ($symptom->isDirty() || $drugsChanged) {
                $symptom->forceFill(['validated_at' => null, 'validated_by' => null]);
            }

            $symptom->save();
        });

        return redirect()->route('admin.symptoms.index')->with('success', 'Keluhan diperbarui.');
    }

    public function validateSymptom(Request $request, Symptom $symptom)
    {
        $symptom->forceFill(['validated_at' => now(), 'validated_by' => $request->user()->id])->save();

        return redirect()->route('admin.symptoms.index')->with('success', 'Keluhan divalidasi dan kini dipakai untuk saran.');
    }

    public function destroy(Symptom $symptom)
    {
        $symptom->delete();

        return redirect()->route('admin.symptoms.index')->with('success', 'Keluhan berhasil dihapus.');
    }

    private function form(Symptom $symptom)
    {
        return view('admin.symptoms.form', [
            'symptom' => $symptom,
            'drugs' => Drug::query()->where('is_otc', true)->orderBy('name')->get(),
            'selectedDrugs' => $symptom->exists ? $symptom->drugs()->pluck('drugs.id')->all() : [],
        ]);
    }

    private function validated(Request $request, ?Symptom $symptom = null): array
    {
        return $request->validate(
            [
                'name' => ['required', 'string', 'max:100', Rule::unique('symptoms')->ignore($symptom?->id)],
                'keywords' => ['required', 'string', 'max:500'],
                'level' => ['required', Rule::in(array_keys(Symptom::LEVELS))],
                'specialty' => ['nullable', 'required_if:level,'.Symptom::SEE_DOCTOR, 'string', 'max:100'],
                'advice' => ['required', 'string', 'max:2000'],
                'warning_signs' => ['nullable', 'string', 'max:2000'],
                'drugs' => ['nullable', 'array', 'prohibited_if:level,'.Symptom::EMERGENCY],
                'drugs.*' => ['integer', Rule::exists('drugs', 'id')->where('is_otc', true)],
            ],
            [
                'name.required' => 'Nama keluhan wajib diisi.',
                'name.max' => 'Nama keluhan maksimal 100 karakter.',
                'name.unique' => 'Keluhan dengan nama ini sudah ada.',
                'keywords.required' => 'Kata kunci wajib diisi.',
                'keywords.max' => 'Kata kunci maksimal 500 karakter.',
                'level.required' => 'Tingkat keluhan wajib dipilih.',
                'level.in' => 'Tingkat keluhan tidak valid.',
                'specialty.required_if' => 'Spesialisasi wajib diisi untuk keluhan yang perlu ke dokter.',
                'specialty.max' => 'Spesialisasi maksimal 100 karakter.',
                'advice.required' => 'Informasi umum wajib diisi.',
                'advice.max' => 'Informasi umum maksimal 2000 karakter.',
                'warning_signs.max' => 'Tanda bahaya maksimal 2000 karakter.',
                'drugs.prohibited_if' => 'Keluhan darurat tidak boleh memiliki saran obat.',
                'drugs.*.exists' => 'Hanya obat bebas yang boleh dipilih.',
            ]
        );
    }
}
