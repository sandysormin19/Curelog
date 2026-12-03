<?php

namespace App\Http\Controllers;

use App\Models\Medication;
use App\Services\CareContext;
use App\Services\DoseTracker;
use App\Services\PremiumService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MedicationController extends Controller
{
    public function __construct(private CareContext $care, private PremiumService $premium)
    {
    }

    public function index(Request $request, DoseTracker $tracker)
    {
        $subject = $this->care->subject($request);

        $tracker->markMissed($subject);

        $medications = $subject
            ->medications()
            ->with('schedules')
            ->orderBy('name')
            ->get();

        $todayDoses = $tracker->todayDoses($medications);

        $lowStock = $medications->filter(fn (Medication $medication) => $medication->isLowStock());

        return view('medications.index', [
            'medications' => $medications,
            'todayDoses' => $todayDoses,
            'lowStock' => $lowStock,
            'hasPremium' => $subject->hasPremiumAccess(),
            'canAdd' => $this->premium->canAddMedication($subject),
        ]);
    }

    public function create(Request $request)
    {
        if (! $this->premium->canAddMedication($this->care->subject($request))) {
            return $this->limitReached();
        }

        return view('medications.form', [
            'medication' => new Medication(['units_per_dose' => 1, 'stock_unit' => 'tablet']),
            'times' => ['08:00'],
        ]);
    }

    public function store(Request $request)
    {
        if (! $this->premium->canAddMedication($this->care->subject($request))) {
            return $this->limitReached();
        }

        $validated = $this->validateMedication($request);

        DB::transaction(function () use ($request, $validated) {
            $medication = $this->care->subject($request)->medications()->create($validated);

            $this->syncSchedules($medication, $validated['times']);
        });

        return redirect()
            ->route('medications.index')
            ->with('success', 'Obat berhasil ditambahkan.');
    }

    public function edit(Request $request, int $medication)
    {
        $medication = $this->findOwned($request, $medication);

        return view('medications.form', [
            'medication' => $medication,
            'times' => $medication->schedules->pluck('time')->all(),
        ]);
    }

    public function update(Request $request, int $medication)
    {
        $medication = $this->findOwned($request, $medication);
        $validated = $this->validateMedication($request);

        DB::transaction(function () use ($medication, $validated) {
            $medication->update($validated);

            $this->syncSchedules($medication, $validated['times']);
        });

        return redirect()
            ->route('medications.index')
            ->with('success', 'Obat berhasil diperbarui.');
    }

    public function destroy(Request $request, int $medication)
    {
        $this->findOwned($request, $medication)->delete();

        return redirect()
            ->route('medications.index')
            ->with('success', 'Obat berhasil dihapus.');
    }

    public function restock(Request $request, int $medication)
    {
        $medication = $this->findOwned($request, $medication);

        $validated = $request->validate(
            ['amount' => ['required', 'numeric', 'min:0.25', 'max:10000']],
            [
                'amount.required' => 'Jumlah stok wajib diisi.',
                'amount.numeric' => 'Jumlah stok harus berupa angka.',
                'amount.min' => 'Jumlah stok minimal 0,25.',
                'amount.max' => 'Jumlah stok maksimal 10.000 sekali tambah.',
            ]
        );

        $medication->increment('stock_quantity', $validated['amount']);

        return redirect()
            ->route('medications.index')
            ->with('success', 'Stok '.$medication->name.' berhasil ditambah.');
    }

    private function limitReached()
    {
        return redirect()
            ->route('medications.index')
            ->withErrors([
                'plan' => 'Paket gratis dibatasi '.config('curelog.premium.free_medications').' obat. '
                    .'Hapus salah satu obat atau gunakan paket premium untuk menambah obat.',
            ]);
    }

    /**
     * Mencari lewat akun yang sedang dikelola agar obat milik akun lain menghasilkan 404.
     */
    private function findOwned(Request $request, int $id): Medication
    {
        return $this->care->subject($request)->medications()->with('schedules')->findOrFail($id);
    }

    private function validateMedication(Request $request): array
    {
        return $request->validate(
            [
                'name' => ['required', 'string', 'max:100'],
                'dosage' => ['required', 'string', 'max:50'],
                'units_per_dose' => ['required', 'numeric', 'min:0.25', 'max:1000'],
                'stock_quantity' => ['required', 'numeric', 'min:0', 'max:100000'],
                'stock_unit' => ['required', Rule::in(Medication::STOCK_UNITS)],
                'notes' => ['nullable', 'string', 'max:500'],
                'times' => ['required', 'array', 'min:1', 'max:8'],
                'times.*' => ['required', 'date_format:H:i', 'distinct'],
            ],
            [
                'name.required' => 'Nama obat wajib diisi.',
                'name.max' => 'Nama obat maksimal 100 karakter.',
                'dosage.required' => 'Dosis wajib diisi.',
                'dosage.max' => 'Dosis maksimal 50 karakter.',
                'units_per_dose.required' => 'Jumlah sekali minum wajib diisi.',
                'units_per_dose.numeric' => 'Jumlah sekali minum harus berupa angka.',
                'units_per_dose.min' => 'Jumlah sekali minum minimal 0,25.',
                'units_per_dose.max' => 'Jumlah sekali minum maksimal 1.000.',
                'stock_quantity.required' => 'Jumlah stok wajib diisi.',
                'stock_quantity.numeric' => 'Jumlah stok harus berupa angka.',
                'stock_quantity.min' => 'Jumlah stok tidak boleh negatif.',
                'stock_quantity.max' => 'Jumlah stok maksimal 100.000.',
                'stock_unit.required' => 'Satuan wajib dipilih.',
                'stock_unit.in' => 'Satuan tidak valid.',
                'notes.max' => 'Catatan maksimal 500 karakter.',
                'times.required' => 'Tambahkan minimal satu jam minum.',
                'times.min' => 'Tambahkan minimal satu jam minum.',
                'times.max' => 'Jam minum maksimal 8 kali sehari.',
                'times.*.required' => 'Jam minum wajib diisi.',
                'times.*.date_format' => 'Format jam minum tidak valid.',
                'times.*.distinct' => 'Jam minum tidak boleh sama.',
            ]
        );
    }

    /**
     * Jadwal yang tidak berubah dipertahankan agar ID-nya tetap stabil.
     */
    private function syncSchedules(Medication $medication, array $times): void
    {
        $medication->schedules()->whereNotIn('time', $times)->delete();

        foreach ($times as $time) {
            $medication->schedules()->firstOrCreate(['time' => $time]);
        }
    }
}
