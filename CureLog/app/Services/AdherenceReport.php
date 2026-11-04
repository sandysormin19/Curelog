<?php

namespace App\Services;

use App\Models\DoseLog;
use App\Models\User;
use Illuminate\Support\Collection;

class AdherenceReport
{
    public const DAYS = 7;

    private const DAY_NAMES = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

    public function __construct(private DoseTracker $tracker)
    {
    }

    /**
     * Ringkasan kepatuhan 7 hari terakhir, termasuk hari ini. Hanya dosis yang sudah
     * diminum atau terlewat yang dihitung, sehingga dosis yang belum waktunya
     * tidak menurunkan persentase.
     */
    public function for(User $patient): array
    {
        $this->tracker->markMissed($patient);

        $logs = DoseLog::query()
            ->whereIn('medication_id', $patient->medications()->select('id'))
            ->whereIn('status', [DoseLog::TAKEN, DoseLog::MISSED])
            ->where('scheduled_at', '>=', now()->subDays(self::DAYS - 1)->startOfDay())
            ->with('medication')
            ->get();

        return array_merge($this->summarize($logs), [
            'late' => $logs->filter(fn (DoseLog $log) => $this->isLate($log))->count(),
            'days' => $this->byDay($logs),
            'medications' => $this->byMedication($logs),
        ]);
    }

    private function byDay(Collection $logs): array
    {
        $grouped = $logs->groupBy(fn (DoseLog $log) => $log->scheduled_at->format('Y-m-d'));
        $days = [];

        for ($offset = self::DAYS - 1; $offset >= 0; $offset--) {
            $date = now()->subDays($offset);

            $days[] = array_merge(
                $this->summarize($grouped->get($date->format('Y-m-d'), collect())),
                [
                    'dayName' => self::DAY_NAMES[$date->dayOfWeek],
                    'date' => $date->format('d/m'),
                    'labeled' => false,
                ]
            );
        }

        // Hanya nilai terendah dan terbaru yang diberi angka langsung; sisanya ada di tooltip dan tabel.
        $withData = array_filter($days, fn (array $day) => $day['percent'] !== null);

        if ($withData) {
            $days[array_key_last($withData)]['labeled'] = true;

            $lowestPercent = min(array_column($withData, 'percent'));

            foreach ($withData as $index => $day) {
                if ($day['percent'] === $lowestPercent) {
                    $days[$index]['labeled'] = true;
                    break;
                }
            }
        }

        return $days;
    }

    private function byMedication(Collection $logs): array
    {
        return $logs
            ->groupBy('medication_id')
            ->map(fn (Collection $group) => array_merge(
                $this->summarize($group),
                ['name' => $group->first()->medication->name]
            ))
            ->sortBy([['percent', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    private function summarize(Collection $logs): array
    {
        $taken = $logs->where('status', DoseLog::TAKEN)->count();
        $missed = $logs->where('status', DoseLog::MISSED)->count();
        $total = $taken + $missed;

        return [
            'taken' => $taken,
            'missed' => $missed,
            'total' => $total,
            'percent' => $total > 0 ? (int) round($taken / $total * 100) : null,
        ];
    }

    /**
     * Terlambat berarti dikonfirmasi setelah batas waktu dosis dianggap terlewat.
     */
    private function isLate(DoseLog $log): bool
    {
        return $log->status === DoseLog::TAKEN
            && $log->taken_at->gt($log->scheduled_at->copy()->addHours(DoseTracker::MISSED_AFTER_HOURS));
    }
}
