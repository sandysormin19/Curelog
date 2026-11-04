<?php

namespace App\Http\Controllers;

use App\Models\Symptom;
use App\Services\CareContext;
use App\Services\SymptomAdvisor;
use Illuminate\Http\Request;

class AdviceController extends Controller
{
    public function __construct(private CareContext $care)
    {
    }

    public function index(Request $request)
    {
        return $this->page($request);
    }

    /**
     * Memakai POST dan tidak menyimpan apa pun, agar keluhan kesehatan
     * tidak tercatat di URL, riwayat browser, maupun database.
     */
    public function check(Request $request, SymptomAdvisor $advisor)
    {
        $validated = $request->validate(
            ['complaint' => ['required', 'string', 'max:500']],
            [
                'complaint.required' => 'Tuliskan keluhan terlebih dahulu.',
                'complaint.max' => 'Keluhan maksimal 500 karakter.',
            ]
        );

        return $this->page(
            $request,
            $validated['complaint'],
            $advisor->advise($validated['complaint'], $this->care->subject($request))
        );
    }

    private function page(Request $request, string $complaint = '', ?array $result = null)
    {
        $patient = $this->care->activePatient($request);

        return view('advice.index', [
            'complaint' => $complaint,
            'result' => $result,
            'patient' => $patient,
            'profileUrl' => $patient
                ? route('care.health.edit', $patient->id)
                : route('profile').'#profil-kesehatan',
            'symptoms' => Symptom::query()
                ->validated()
                ->where('level', '!=', Symptom::EMERGENCY)
                ->orderBy('name')
                ->pluck('name'),
        ]);
    }
}
