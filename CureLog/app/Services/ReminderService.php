<?php

namespace App\Services;

use App\Http\Controllers\SeniorController;
use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\User;
use App\Notifications\CareReminder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Throwable;

class ReminderService
{
    public const REPEAT_AFTER_MINUTES = 60;

    // Dosis terlewat yang lebih lama dari ini tidak diberitahukan lagi,
    // agar pengingat yang baru dinyalakan tidak mengirim tumpukan pesan lama.
    private const MISSED_NOTICE_WINDOW_HOURS = 24;

    private int $sent = 0;

    public function __construct(private DoseTracker $tracker)
    {
    }

    /**
     * Menjalankan semua pengingat dan mengembalikan jumlah notifikasi yang dikirim.
     */
    public function run(): int
    {
        $this->sent = 0;

        User::query()
            ->whereHas('medications')
            ->chunkById(100, function ($patients) {
                foreach ($patients as $patient) {
                    $this->processPatient($patient);
                }
            });

        return $this->sent;
    }

    private function processPatient(User $patient): void
    {
        $this->tracker->markMissed($patient);

        $medications = $patient->medications()->with('schedules')->get();

        $this->sendDoseReminders($patient, $medications);
        $this->sendMissedNotices($patient, $medications);
        $this->sendLowStockAlerts($patient, $medications);
    }

    private function sendDoseReminders(User $patient, $medications): void
    {
        foreach ($this->tracker->todayDoses($medications) as $dose) {
            $kind = $this->reminderKind($dose);

            if (! $kind || ! $this->claimReminder($dose['medication'], $dose['scheduledAt'], $kind)) {
                continue;
            }

            $this->notify($patient, new CareReminder(
                $kind === 'due' ? 'Saatnya minum obat' : 'Pengingat ulang minum obat',
                $this->describe($dose['medication']).' dijadwalkan pukul '.$dose['schedule']->time.'. '
                    .'Tekan "Sudah diminum" setelah obat diminum.',
                $this->dosePath($patient),
                CareReminder::DOSE
            ));
        }
    }

    /**
     * Mode lansia membuka halaman konfirmasi langsung dari pengingat, tanpa perlu login.
     */
    private function dosePath(User $patient): string
    {
        if (! $patient->senior_mode) {
            return route('medications.index', [], false);
        }

        return URL::temporarySignedRoute(
            'senior.show',
            now()->addHours(SeniorController::LINK_VALID_HOURS),
            ['user' => $patient->id],
            false
        );
    }

    /**
     * Saat penjadwal tertinggal, hanya pengingat terbaru yang dikirim.
     */
    private function reminderKind(array $dose): ?string
    {
        if ($dose['status'] !== DoseTracker::DUE) {
            return null;
        }

        if ($dose['log']?->status === DoseLog::SNOOZED) {
            return 'snooze:'.$dose['log']->snoozed_until->format('Hi');
        }

        $repeatAt = $dose['scheduledAt']->copy()->addMinutes(self::REPEAT_AFTER_MINUTES);

        return now()->gte($repeatAt) ? 'repeat' : 'due';
    }

    private function claimReminder(Medication $medication, $scheduledAt, string $kind): bool
    {
        return DB::table('dose_reminders')->insertOrIgnore([
            'medication_id' => $medication->id,
            'scheduled_at' => $scheduledAt->format('Y-m-d H:i:s'),
            'kind' => $kind,
            'created_at' => now(),
        ]) > 0;
    }

    private function sendMissedNotices(User $patient, $medications): void
    {
        $logs = DoseLog::query()
            ->whereIn('medication_id', $medications->modelKeys())
            ->where('status', DoseLog::MISSED)
            ->whereNull('caregiver_notified_at')
            ->where('scheduled_at', '>=', now()->subHours(self::MISSED_NOTICE_WINDOW_HOURS))
            ->orderBy('scheduled_at')
            ->get();

        if ($logs->isEmpty()) {
            return;
        }

        $caregivers = $patient->caregivers()->get();

        foreach ($logs as $log) {
            $claimed = DoseLog::query()
                ->whereKey($log->id)
                ->whereNull('caregiver_notified_at')
                ->update(['caregiver_notified_at' => now()]);

            if (! $claimed) {
                continue;
            }

            $medication = $medications->firstWhere('id', $log->medication_id);

            foreach ($caregivers as $caregiver) {
                $this->notify($caregiver, new CareReminder(
                    'Dosis obat terlewat',
                    $patient->name.' belum mengonfirmasi '.$this->describe($medication)
                        .' yang dijadwalkan pukul '.$log->scheduled_at->format('H:i')
                        .' pada '.$log->scheduled_at->format('d/m/Y').'.',
                    route('care.index', [], false),
                    CareReminder::MISSED
                ));
            }
        }
    }

    /**
     * Dikirim sekali setiap stok menipis, dan bisa terkirim lagi setelah stok ditambah.
     */
    private function sendLowStockAlerts(User $patient, $medications): void
    {
        $caregivers = null;

        foreach ($medications as $medication) {
            if (! $medication->isLowStock()) {
                if ($medication->low_stock_notified_at) {
                    $medication->forceFill(['low_stock_notified_at' => null])->save();
                }

                continue;
            }

            if ($medication->low_stock_notified_at) {
                continue;
            }

            $medication->forceFill(['low_stock_notified_at' => now()])->save();

            $remaining = $medication->daysLeft() === 0
                ? 'stoknya tidak cukup untuk hari ini'
                : 'stoknya cukup untuk '.$medication->daysLeft().' hari lagi';

            $this->notify($patient, new CareReminder(
                'Stok obat hampir habis',
                'Sisa '.$medication->name.' '.$medication->stockLabel().', '.$remaining.'. Segera beli ulang.',
                route('prices.index', ['q' => $medication->name], false),
                CareReminder::STOCK
            ));

            $caregivers ??= $patient->caregivers()->get();

            foreach ($caregivers as $caregiver) {
                $this->notify($caregiver, new CareReminder(
                    'Stok obat orang tua hampir habis',
                    'Sisa '.$medication->name.' milik '.$patient->name.' '.$medication->stockLabel().', '.$remaining.'.',
                    route('prices.index', ['q' => $medication->name], false),
                    CareReminder::STOCK
                ));
            }
        }
    }

    private function describe(Medication $medication): string
    {
        return $medication->name.' '.$medication->dosage.' ('.$medication->doseLabel().')';
    }

    /**
     * Kegagalan satu email tidak boleh menghentikan pengingat untuk pengguna lain.
     */
    private function notify(User $user, CareReminder $notification): void
    {
        try {
            $user->notify($notification);
            $this->sent++;
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
