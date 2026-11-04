<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AdherenceReport;
use App\Services\CareContext;
use Illuminate\Http\Request;

class AdherenceController extends Controller
{
    public function __construct(private AdherenceReport $report)
    {
    }

    /**
     * Kepatuhan akun yang sedang dikelola: akun sendiri, atau orang tua saat mode kelola.
     */
    public function index(Request $request, CareContext $care)
    {
        $active = $care->activePatient($request);

        return $this->render(
            $care->subject($request),
            $active !== null,
            route('medications.index')
        );
    }

    /**
     * Mencari lewat tautan caregiver agar akun yang tidak terhubung menghasilkan 404.
     */
    public function patient(Request $request, int $patient)
    {
        return $this->render(
            $request->user()->patients()->findOrFail($patient),
            true,
            route('care.index')
        );
    }

    private function render(User $patient, bool $forOther, string $backUrl)
    {
        return view('adherence.index', [
            'patient' => $patient,
            'forOther' => $forOther,
            'backUrl' => $backUrl,
            'report' => $this->report->for($patient),
        ]);
    }
}
