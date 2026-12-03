<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\Medication;
use App\Models\MedicationSchedule;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DoseTracker
{
    public const UPCOMING = 'upcoming';
    public const DUE = 'due';

    public const MISSED_AFTER_HOURS = 2;
    public const SNOOZE_MINUTES = 30;
    public const HISTORY_DAYS = 7;

    /**
     * Menyimpan dosis yang lewat batas waktu tanpa konfirmasi sebagai "terlewat".
     */
    public function markMissed(User $user): void
    {
        $now = now();
        $from = $now->copy()->subDays(self::HISTORY_DAYS)->startOfDay();
        $medications = $user->medications()->with('schedules')->get();

        $logs = DoseLog::query()
            ->whereIn('medication_id', $medications->modelKeys())
            ->where('scheduled_at', '>=', $from)
            ->get()
            ->keyBy(fn (DoseLog $log) => $this->key($log->medication_id, $log->scheduled_at));

        foreach ($medications as $medication) {
            foreach ($medication->schedules as $schedule) {
                for ($day = $from->copy(); $day->lte($now); $day->addDay()) {
                    $scheduledAt = $this->scheduledAt($day, $schedule->time);

                    if (! $this->applies($schedule, $scheduledAt) || ! $this->isPastDeadline($scheduledAt)) {
                        continue;
                    }

                    $log = $logs->get($this->key($medication->id, $scheduledAt));

                    if (! $log) {
                        $medication->doseLogs()->firstOrCreate(
                            ['scheduled_at' => $scheduledAt],
                            ['status' => DoseLog::MISSED]
                        );
                    } elseif ($log->status === DoseLog::SNOOZED) {
                        $log->update(['status' => DoseLog::MISSED, 'snoozed_until' => null]);
                    }
                }
            }
        }
    }

    /**
     * Daftar dosis hari ini, urut menurut waktu, lengkap dengan statusnya. Dosis larut
     * malam kemarin ikut tampil selama batas waktunya belum lewat, agar dosis pukul
     * 23.00 yang diminum lewat tengah malam tetap bisa dikonfirmasi.
     *
     * @param  Collection<int, Medication>  $medications
     */
    public function todayDoses(Collection $medications): Collection
    {
        $today = now()->startOfDay();
        $yesterday = $today->copy()->subDay();

        $logs = DoseLog::query()
            ->whereIn('medication_id', $medications->pluck('id'))
            ->whereBetween('scheduled_at', [$yesterday, $today->copy()->endOfDay()])
            ->with('confirmedBy')
            ->get()
            ->keyBy(fn (DoseLog $log) => $this->key($log->medication_id, $log->scheduled_at));

        return $medications
            ->flatMap(fn (Medication $medication) => $medication->schedules->flatMap(
                function (MedicationSchedule $schedule) use ($medication, $today, $yesterday, $logs) {
                    $doses = [];

                    foreach ([$yesterday, $today] as $day) {
                        $scheduledAt = $this->scheduledAt($day, $schedule->time);

                        if ($day->lt($today) && $this->isPastDeadline($scheduledAt)) {
                            continue;
                        }

                        $log = $logs->get($this->key($medication->id, $scheduledAt));

                        $doses[] = [
                            'medication' => $medication,
                            'schedule' => $schedule,
                            'scheduledAt' => $scheduledAt,
                            'log' => $log,
                            'status' => $this->status($scheduledAt, $log),
                        ];
                    }

                    return $doses;
                }
            ))
            ->filter(fn (array $dose) => $this->applies($dose['schedule'], $dose['scheduledAt']))
            ->sortBy(fn (array $dose) => $dose['scheduledAt']->getTimestamp())
            ->values();
    }

    /**
     * Menentukan waktu dosis dari tanggal yang dikirim form. Hanya hari ini, atau
     * kemarin selama batas waktunya belum lewat. Selain itu mengembalikan null.
     */
    public function resolveDose(MedicationSchedule $schedule, ?string $date): ?CarbonInterface
    {
        if ($date === now()->format('Y-m-d')) {
            return $this->scheduledAt(now(), $schedule->time);
        }

        if ($date === now()->subDay()->format('Y-m-d')) {
            $scheduledAt = $this->scheduledAt(now()->subDay(), $schedule->time);

            return $this->isPastDeadline($scheduledAt) ? null : $scheduledAt;
        }

        return null;
    }

    /**
     * Mengonfirmasi dosis dan memotong stok. Mengembalikan null jika sudah tercatat.
     */
    public function take(MedicationSchedule $schedule, User $confirmedBy, CarbonInterface $scheduledAt): ?DoseLog
    {
        return DB::transaction(function () use ($schedule, $scheduledAt, $confirmedBy) {
            $medication = Medication::query()->lockForUpdate()->findOrFail($schedule->medication_id);
            $log = $medication->doseLogs()->where('scheduled_at', $scheduledAt)->first();

            if ($log?->status === DoseLog::TAKEN) {
                return null;
            }

            // Dosis tetap dicatat meski stok kurang, karena obatnya sudah terlanjur diminum.
            $deducted = min($medication->units_per_dose, $medication->stock_quantity);

            $medication->update(['stock_quantity' => $medication->stock_quantity - $deducted]);

            return $medication->doseLogs()->updateOrCreate(
                ['scheduled_at' => $scheduledAt],
                [
                    'status' => DoseLog::TAKEN,
                    'taken_at' => now(),
                    'confirmed_by' => $confirmedBy->id,
                    'snoozed_until' => null,
                    'units_deducted' => $deducted,
                ]
            );
        });
    }

    /**
     * Menunda dosis. Tenggat terlewat tidak ikut mundur, agar penundaan
     * berulang tidak membuat dosis lolos dari pencatatan.
     */
    public function snooze(MedicationSchedule $schedule, CarbonInterface $scheduledAt): ?DoseLog
    {
        if (now()->lt($scheduledAt) || $this->isPastDeadline($scheduledAt)) {
            return null;
        }

        return DB::transaction(function () use ($schedule, $scheduledAt) {
            $medication = Medication::query()->lockForUpdate()->findOrFail($schedule->medication_id);
            $log = $medication->doseLogs()->where('scheduled_at', $scheduledAt)->first();

            if ($log?->status === DoseLog::TAKEN) {
                return null;
            }

            return $medication->doseLogs()->updateOrCreate(
                ['scheduled_at' => $scheduledAt],
                [
                    'status' => DoseLog::SNOOZED,
                    'snoozed_until' => now()->addMinutes(self::SNOOZE_MINUTES),
                ]
            );
        });
    }

    /**
     * Membatalkan konfirmasi dan mengembalikan stok yang tadi dipotong.
     */
    public function undo(MedicationSchedule $schedule, CarbonInterface $scheduledAt): bool
    {
        return DB::transaction(function () use ($schedule, $scheduledAt) {
            $medication = Medication::query()->lockForUpdate()->findOrFail($schedule->medication_id);
            $log = $medication->doseLogs()->where('scheduled_at', $scheduledAt)->first();

            if ($log?->status !== DoseLog::TAKEN) {
                return false;
            }

            $medication->update(['stock_quantity' => $medication->stock_quantity + $log->units_deducted]);
            $log->delete();

            return true;
        });
    }

    /**
     * Jam yang sudah lewat saat jadwal dibuat tidak dihitung, supaya obat
     * yang baru ditambahkan tidak langsung tercatat terlewat.
     */
    public function applies(MedicationSchedule $schedule, CarbonInterface $scheduledAt): bool
    {
        return $schedule->created_at->copy()->startOfMinute()->lte($scheduledAt);
    }

    public function scheduledAt(CarbonInterface $day, string $time): CarbonInterface
    {
        return $day->copy()->setTimeFromTimeString($time);
    }

    private function status(CarbonInterface $scheduledAt, ?DoseLog $log): string
    {
        if ($log?->status === DoseLog::SNOOZED && $log->snoozed_until->lte(now())) {
            return self::DUE;
        }

        if ($log) {
            return $log->status;
        }

        return now()->lt($scheduledAt) ? self::UPCOMING : self::DUE;
    }

    private function isPastDeadline(CarbonInterface $scheduledAt): bool
    {
        return now()->gte($scheduledAt->copy()->addHours(self::MISSED_AFTER_HOURS));
    }

    private function key(int $medicationId, CarbonInterface $scheduledAt): string
    {
        return $medicationId.'|'.$scheduledAt->format('Y-m-d H:i');
    }
}
