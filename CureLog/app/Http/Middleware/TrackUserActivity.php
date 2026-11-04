<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat hari pengguna aktif untuk metrik pengguna aktif bulanan dan retensi.
 * Hanya tanggal yang dicatat, bukan halaman yang dibuka.
 */
class TrackUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $today = now()->format('Y-m-d');

        if ($user && $request->session()->get('activity_date') !== $today) {
            DB::table('user_activity_days')->insertOrIgnore([
                'user_id' => $user->id,
                'date' => $today,
            ]);

            $request->session()->put('activity_date', $today);
        }

        return $next($request);
    }
}
