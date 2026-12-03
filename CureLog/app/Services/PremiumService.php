<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Batas paket hanya mencegah penambahan baru. Obat yang sudah ada beserta
 * pengingatnya tetap berjalan, agar berakhirnya premium tidak memutus terapi.
 */
class PremiumService
{
    private const DOUBLE_SUBMIT_SECONDS = 5;

    public function canAddMedication(User $patient): bool
    {
        return $patient->hasPremiumAccess()
            || $patient->medications()->count() < config('curelog.premium.free_medications');
    }

    public function canAddCaregiver(User $patient, User $caregiver): bool
    {
        return $patient->hasPremiumAccess()
            || $caregiver->isPremium()
            || $patient->caregivers()->count() < config('curelog.premium.free_caregivers');
    }

    /**
     * Mencatat pembayaran simulasi. Masa aktif diperpanjang dari tanggal berakhir
     * jika masih aktif, sehingga sisa hari tidak hangus. Mengembalikan null jika
     * permintaan ini klik ganda.
     */
    public function subscribe(User $user): ?Payment
    {
        return DB::transaction(function () use ($user) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            $isDoubleSubmit = $user->payments()
                ->where('created_at', '>', now()->subSeconds(self::DOUBLE_SUBMIT_SECONDS))
                ->exists();

            if ($isDoubleSubmit) {
                return null;
            }

            $start = $user->isPremium() ? $user->premium_until : now();
            $end = $start->copy()->addDays(config('curelog.premium.days'));

            $user->forceFill(['premium_until' => $end])->save();

            return $user->payments()->create([
                'amount' => config('curelog.premium.price'),
                'period_end' => $end,
            ]);
        });
    }

    public function end(User $user): void
    {
        $user->forceFill(['premium_until' => null])->save();
    }
}
