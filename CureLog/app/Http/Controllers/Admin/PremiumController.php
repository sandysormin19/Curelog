<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoseLog;
use App\Models\ListingPayment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PremiumController extends Controller
{
    public function index()
    {
        $users = User::query()->count();
        $premium = User::query()->where('premium_until', '>', now())->count();
        $today = now()->format('Y-m-d');
        $thirtyDaysAgo = now()->subDays(30)->format('Y-m-d');
        $sixtyDaysAgo = now()->subDays(60)->format('Y-m-d');

        $activeNow = DB::table('user_activity_days')
            ->where('date', '>', $thirtyDaysAgo)
            ->where('date', '<=', $today)
            ->distinct()
            ->pluck('user_id');

        $activeBefore = DB::table('user_activity_days')
            ->where('date', '>', $sixtyDaysAgo)
            ->where('date', '<=', $thirtyDaysAgo)
            ->distinct()
            ->pluck('user_id');

        $resolved = DoseLog::query()
            ->whereIn('status', [DoseLog::TAKEN, DoseLog::MISSED])
            ->where('scheduled_at', '>=', now()->subDays(30))
            ->count();

        $taken = DoseLog::query()
            ->where('status', DoseLog::TAKEN)
            ->where('scheduled_at', '>=', now()->subDays(30))
            ->count();

        return view('admin.premium.index', [
            'users' => $users,
            'premium' => $premium,
            'conversion' => $users > 0 ? (int) round($premium / $users * 100) : 0,
            'activeUsers' => $activeNow->count(),
            // Retensi: pengguna aktif pada 30 hari sebelumnya yang masih aktif 30 hari terakhir.
            'retention' => $activeBefore->isNotEmpty()
                ? (int) round($activeBefore->intersect($activeNow)->count() / $activeBefore->count() * 100)
                : null,
            'adherence' => $resolved > 0 ? (int) round($taken / $resolved * 100) : null,
            'referred' => User::query()->whereNotNull('referred_by')->count(),
            'revenue' => Payment::query()->sum('amount'),
            'listingRevenue' => ListingPayment::query()->sum('amount'),
            'commission' => Order::query()->where('status', '!=', Order::CANCELLED)->sum('commission'),
            'payments' => Payment::query()->with('user')->latest()->orderByDesc('id')->paginate(30),
        ]);
    }
}
