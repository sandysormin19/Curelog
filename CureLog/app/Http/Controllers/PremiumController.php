<?php

namespace App\Http\Controllers;

use App\Services\PremiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PremiumController extends Controller
{
    public function __construct(private PremiumService $premium)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        return view('premium.index', [
            'user' => $user,
            'payments' => $user->payments()->latest()->orderByDesc('id')->take(12)->get(),
            'viaFamily' => $user->isPremium()
                ? null
                : $user->caregivers()->where('premium_until', '>', now())->orderBy('name')->first(),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $payment = $this->premium->subscribe($request->user());

        return redirect()->route('premium.index')->with(
            'success',
            $payment
                ? 'Simulasi pembayaran berhasil. Premium aktif sampai '.$payment->period_end->format('d/m/Y').'.'
                : 'Pembayaran sudah tercatat.'
        );
    }

    public function end(Request $request): RedirectResponse
    {
        $this->premium->end($request->user());

        return redirect()
            ->route('premium.index')
            ->with('success', 'Premium diakhiri. Obat dan pengingat yang sudah ada tetap berjalan.');
    }
}
