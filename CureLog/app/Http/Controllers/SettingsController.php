<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('customize-features');
    }

    public function update(Request $request)
    {
        // Checkbox yang tidak dicentang tidak terkirim, jadi semuanya dibaca sebagai boolean.
        $request->user()->forceFill([
            'email_dose_reminders' => $request->boolean('email_dose_reminders'),
            'email_missed_alerts' => $request->boolean('email_missed_alerts'),
            'email_stock_alerts' => $request->boolean('email_stock_alerts'),
            'senior_mode' => $request->boolean('senior_mode'),
        ])->save();

        return redirect()->route('customize.features')->with('success', 'Pengaturan tersimpan.');
    }
}
