<?php

namespace App\Http\Controllers;

use App\Models\MedicationSchedule;
use App\Models\User;
use App\Services\DoseTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Mode lansia: satu halaman berhuruf besar yang bisa dibuka dari tautan pengingat
 * tanpa login. Tautannya bertanda tangan dan kedaluwarsa, dan halamannya hanya
 * bisa menampilkan serta mengonfirmasi dosis milik akun itu.
 */
class SeniorController extends Controller
{
    public const LINK_VALID_HOURS = 24;

    public function __construct(private DoseTracker $tracker)
    {
    }

    public function open(Request $request): RedirectResponse
    {
        return redirect($this->signed('senior.show', ['user' => $request->user()->id]));
    }

    public function show(User $user)
    {
        $this->tracker->markMissed($user);

        $doses = $this->tracker->todayDoses($user->medications()->with('schedules')->get())
            ->reject(fn (array $dose) => $dose['status'] === 'missed' && ! $dose['scheduledAt']->isToday());

        return view('senior.show', [
            'user' => $user,
            'doses' => $doses->map(fn (array $dose) => $dose + [
                'takeUrl' => $this->signed('senior.take', ['user' => $user->id, 'schedule' => $dose['schedule']->id]),
                'snoozeUrl' => $this->signed('senior.snooze', ['user' => $user->id, 'schedule' => $dose['schedule']->id]),
            ]),
        ]);
    }

    public function take(Request $request, User $user, int $schedule): RedirectResponse
    {
        [$schedule, $scheduledAt] = $this->findDose($request, $user, $schedule);

        if (! $scheduledAt) {
            return $this->back($user, 'Waktu minum obat ini sudah lewat.');
        }

        $this->tracker->take($schedule, $user, $scheduledAt);

        return $this->back($user, 'Terima kasih, sudah dicatat.');
    }

    public function snooze(Request $request, User $user, int $schedule): RedirectResponse
    {
        [$schedule, $scheduledAt] = $this->findDose($request, $user, $schedule);

        $log = $scheduledAt ? $this->tracker->snooze($schedule, $scheduledAt) : null;

        return $this->back(
            $user,
            $log ? 'Baik, kami ingatkan lagi pukul '.$log->snoozed_until->format('H:i').'.' : 'Obat ini tidak bisa ditunda.'
        );
    }

    /**
     * @return array{0: MedicationSchedule, 1: \Carbon\CarbonInterface|null}
     */
    private function findDose(Request $request, User $user, int $id): array
    {
        $schedule = MedicationSchedule::query()
            ->whereHas('medication', fn ($query) => $query->where('user_id', $user->id))
            ->findOrFail($id);

        $scheduledAt = $this->tracker->resolveDose($schedule, $request->input('date'));

        if ($scheduledAt && ! $this->tracker->applies($schedule, $scheduledAt)) {
            $scheduledAt = null;
        }

        return [$schedule, $scheduledAt];
    }

    private function back(User $user, string $message): RedirectResponse
    {
        return redirect($this->signed('senior.show', ['user' => $user->id]))->with('success', $message);
    }

    private function signed(string $name, array $parameters): string
    {
        return URL::temporarySignedRoute($name, now()->addHours(self::LINK_VALID_HOURS), $parameters, false);
    }
}
