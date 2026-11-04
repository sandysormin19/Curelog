<?php

namespace App\Http\Controllers;

use App\Models\DoseLog;
use App\Models\MedicationSchedule;
use App\Services\CareContext;
use App\Services\DoseTracker;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DoseController extends Controller
{
    public function __construct(private DoseTracker $tracker, private CareContext $care)
    {
    }

    public function history(Request $request)
    {
        $subject = $this->care->subject($request);

        $this->tracker->markMissed($subject);

        $logs = DoseLog::query()
            ->whereIn('medication_id', $subject->medications()->select('id'))
            ->where('scheduled_at', '>=', now()->subDays(DoseTracker::HISTORY_DAYS)->startOfDay())
            ->with(['medication', 'confirmedBy'])
            ->orderByDesc('scheduled_at')
            ->get();

        return view('medications.history', [
            'days' => $logs->groupBy(fn (DoseLog $log) => $log->scheduled_at->format('Y-m-d')),
        ]);
    }

    public function take(Request $request, int $schedule): RedirectResponse
    {
        [$schedule, $scheduledAt] = $this->findDose($request, $schedule);
        $log = $this->tracker->take($schedule, $request->user(), $scheduledAt);

        if (! $log) {
            return $this->done('Dosis ini sudah tercatat sebelumnya.');
        }

        $medication = $log->medication;
        $message = $medication->name.' pukul '.$schedule->time.' tercatat sudah diminum.';

        if ($log->units_deducted < $medication->units_per_dose) {
            $message .= ' Stok tercatat habis, perbarui jumlahnya jika masih ada.';
        }

        return $this->done($message);
    }

    public function snooze(Request $request, int $schedule): RedirectResponse
    {
        [$schedule, $scheduledAt] = $this->findDose($request, $schedule);
        $log = $this->tracker->snooze($schedule, $scheduledAt);

        if (! $log) {
            return redirect()
                ->route('medications.index')
                ->withErrors(['dose' => 'Dosis ini tidak bisa ditunda.']);
        }

        return $this->done(
            $schedule->medication->name.' ditunda sampai pukul '.$log->snoozed_until->format('H:i').'.'
        );
    }

    public function undo(Request $request, int $schedule): RedirectResponse
    {
        [$schedule, $scheduledAt] = $this->findDose($request, $schedule);

        if (! $this->tracker->undo($schedule, $scheduledAt)) {
            return $this->done('Tidak ada konfirmasi yang perlu dibatalkan.');
        }

        return $this->done('Konfirmasi dibatalkan dan stok '.$schedule->medication->name.' dikembalikan.');
    }

    /**
     * Mencari lewat kepemilikan obat, dan menolak dosis yang batas waktunya sudah
     * lewat agar konfirmasinya tidak tercatat pada tanggal yang salah.
     *
     * @return array{0: MedicationSchedule, 1: CarbonInterface}
     */
    private function findDose(Request $request, int $id): array
    {
        $subject = $this->care->subject($request);

        $schedule = MedicationSchedule::query()
            ->whereHas('medication', fn ($query) => $query->where('user_id', $subject->id))
            ->with('medication')
            ->findOrFail($id);

        $request->validate(
            ['date' => ['required', 'string']],
            ['date.required' => 'Tanggal dosis tidak ditemukan. Muat ulang halaman ini.']
        );

        $scheduledAt = $this->tracker->resolveDose($schedule, $request->input('date'));

        if (! $scheduledAt) {
            throw ValidationException::withMessages([
                'date' => 'Halaman ini sudah kedaluwarsa. Periksa lagi jadwal hari ini.',
            ]);
        }

        abort_unless($this->tracker->applies($schedule, $scheduledAt), 404);

        return [$schedule, $scheduledAt];
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()
            ->route('medications.index')
            ->with('success', $message);
    }
}
