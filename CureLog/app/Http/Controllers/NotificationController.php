<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Diambil sebelum ditandai dibaca, agar yang baru tetap tersorot di halaman ini.
        $notifications = $user->notifications()->take(50)->get();

        $user->unreadNotifications()->update(['read_at' => now()]);

        return view('notifications.index', compact('notifications'));
    }
}
