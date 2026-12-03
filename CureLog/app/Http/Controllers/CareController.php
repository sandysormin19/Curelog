<?php

namespace App\Http\Controllers;

use App\Http\Requests\HealthProfileRequest;
use App\Models\CareInvite;
use App\Models\Medication;
use App\Models\User;
use App\Services\AdherenceReport;
use App\Services\CareContext;
use App\Services\DoseTracker;
use App\Services\PremiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CareController extends Controller
{
    public function __construct(private CareContext $care)
    {
    }

    public function index(Request $request, DoseTracker $tracker, AdherenceReport $report)
    {
        $user = $request->user();

        $patients = $user->patients()
            ->with('healthProfile')
            ->orderBy('name')
            ->get()
            ->map(function (User $patient) use ($tracker, $report) {
                // Laporan ini juga mencatat dosis terlewat, jadi harus dihitung lebih dulu.
                $adherence = $report->for($patient);

                $medications = $patient->medications()->with('schedules')->orderBy('name')->get();

                return [
                    'user' => $patient,
                    'adherence' => $adherence,
                    'doses' => $tracker->todayDoses($medications),
                    'lowStock' => $medications->filter(fn (Medication $medication) => $medication->isLowStock()),
                ];
            });

        return view('care.index', [
            'patients' => $patients,
            'caregivers' => $user->caregivers()->orderBy('name')->get(),
            'invite' => $user->careInvite()->active()->first(),
        ]);
    }

    public function createInvite(Request $request): RedirectResponse
    {
        $request->user()->careInvite()->updateOrCreate([], [
            'code' => CareInvite::generateCode(),
            'expires_at' => now()->addHours(CareInvite::VALID_HOURS),
        ]);

        return $this->done('Kode undangan berhasil dibuat.');
    }

    public function destroyInvite(Request $request): RedirectResponse
    {
        $request->user()->careInvite()->delete();

        return $this->done('Kode undangan dibatalkan.');
    }

    public function redeem(Request $request, PremiumService $premium): RedirectResponse
    {
        $validated = $request->validate(
            ['code' => ['required', 'string', 'max:20']],
            ['code.required' => 'Kode undangan wajib diisi.', 'code.max' => 'Kode undangan tidak valid.']
        );

        $user = $request->user();

        $limitReached = false;

        $patient = DB::transaction(function () use ($user, $validated, $premium, &$limitReached) {
            $invite = CareInvite::query()
                ->active()
                ->where('code', CareInvite::normalizeCode($validated['code']))
                ->lockForUpdate()
                ->first();

            if (! $invite || $invite->patient_id === $user->id) {
                return null;
            }

            $alreadyLinked = $user->patients()->whereKey($invite->patient_id)->exists();

            // Kode tidak dihapus, sehingga masih bisa dipakai setelah berlangganan.
            if (! $alreadyLinked && ! $premium->canAddCaregiver($invite->patient, $user)) {
                $limitReached = true;

                return null;
            }

            $user->patients()->syncWithoutDetaching([$invite->patient_id]);

            // Kode hanya berlaku sekali pakai.
            $invite->delete();

            return $invite->patient;
        });

        if ($limitReached) {
            return redirect()
                ->route('care.index')
                ->withErrors([
                    'plan' => 'Paket gratis dibatasi '.config('curelog.premium.free_caregivers').' keluarga per akun. '
                        .'Gunakan paket premium untuk menambah keluarga.',
                ])
                ->withInput();
        }

        // Pesannya sama untuk semua kegagalan agar tidak membocorkan kode mana yang pernah ada.
        if (! $patient) {
            return redirect()
                ->route('care.index')
                ->withErrors(['code' => 'Kode tidak valid atau sudah kedaluwarsa.'])
                ->withInput();
        }

        return $this->done('Akun Anda berhasil terhubung dengan '.$patient->name.'.');
    }

    public function manage(Request $request, int $patient): RedirectResponse
    {
        $this->care->enter($request, $this->findPatient($request, $patient));

        return redirect()->route('medications.index');
    }

    public function exit(Request $request): RedirectResponse
    {
        $this->care->exit($request);

        return redirect()->route('care.index');
    }

    public function editHealth(Request $request, int $patient)
    {
        $patient = $this->findPatient($request, $patient);

        return view('care.health', [
            'patient' => $patient,
            'health' => $patient->healthProfile,
        ]);
    }

    public function updateHealth(HealthProfileRequest $request, int $patient): RedirectResponse
    {
        $patient = $this->findPatient($request, $patient);

        $patient->healthProfile()->updateOrCreate([], $request->validated());

        return $this->done('Profil kesehatan '.$patient->name.' berhasil disimpan.');
    }

    public function removePatient(Request $request, int $patient): RedirectResponse
    {
        abort_unless($request->user()->patients()->detach($patient), 404);

        return $this->done('Tautan berhasil diputus.');
    }

    public function removeCaregiver(Request $request, int $caregiver): RedirectResponse
    {
        abort_unless($request->user()->caregivers()->detach($caregiver), 404);

        return $this->done('Akses keluarga berhasil dicabut.');
    }

    /**
     * Mencari lewat tautan caregiver agar akun yang tidak terhubung menghasilkan 404.
     */
    private function findPatient(Request $request, int $id): User
    {
        return $request->user()->patients()->findOrFail($id);
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()
            ->route('care.index')
            ->with('success', $message);
    }
}
