<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Menentukan akun yang sedang dikelola: akun sendiri, atau akun orang tua
 * saat caregiver masuk ke mode kelola.
 */
class CareContext
{
    private const SESSION_KEY = 'care_patient_id';
    private const REQUEST_KEY = 'care_active_patient';

    /**
     * Pasien yang sedang dikelola. Tautan dicek pada setiap request, sehingga
     * akses langsung berhenti begitu tautannya diputus.
     */
    public function activePatient(Request $request): ?User
    {
        if ($request->attributes->has(self::REQUEST_KEY)) {
            return $request->attributes->get(self::REQUEST_KEY);
        }

        $patientId = $request->session()->get(self::SESSION_KEY);
        $patient = $patientId ? $request->user()?->patients()->find($patientId) : null;

        if ($patientId && ! $patient) {
            $request->session()->forget(self::SESSION_KEY);
        }

        $request->attributes->set(self::REQUEST_KEY, $patient);

        return $patient;
    }

    public function subject(Request $request): User
    {
        return $this->activePatient($request) ?? $request->user();
    }

    public function enter(Request $request, User $patient): void
    {
        $request->session()->put(self::SESSION_KEY, $patient->id);
    }

    public function exit(Request $request): void
    {
        $request->session()->forget(self::SESSION_KEY);
    }
}
