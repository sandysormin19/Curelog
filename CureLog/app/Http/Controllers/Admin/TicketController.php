<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Notifications\CareReminder;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $openOnly = $request->query('status') === Ticket::OPEN;

        return view('admin.tickets.index', [
            'tickets' => Ticket::query()
                ->with('user')
                ->when($openOnly, fn ($query) => $query->where('status', Ticket::OPEN))
                // Laporan yang menunggu tanggapan tampil paling atas.
                ->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")
                ->latest()
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString(),
            'openCount' => Ticket::query()->where('status', Ticket::OPEN)->count(),
            'openOnly' => $openOnly,
        ]);
    }

    public function show(Ticket $ticket)
    {
        return view('admin.tickets.show', ['ticket' => $ticket->load(['user', 'responder', 'messages.user'])]);
    }

    public function reply(Request $request, Ticket $ticket)
    {
        $validated = $request->validate(
            ['reply' => ['required', 'string', 'max:2000']],
            [
                'reply.required' => 'Tanggapan wajib diisi.',
                'reply.max' => 'Tanggapan maksimal 2000 karakter.',
            ]
        );

        $ticket->forceFill([
            'reply' => $validated['reply'],
            'replied_at' => now(),
            'replied_by' => $request->user()->id,
            'status' => Ticket::ANSWERED,
        ])->save();

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'from_admin' => true,
            'body' => $validated['reply'],
        ]);

        // Tanggapan sudah tersimpan, jadi email yang gagal tidak boleh menggagalkan permintaan ini.
        rescue(fn () => $ticket->user->notify(new CareReminder(
            'Laporan Anda ditanggapi',
            'Admin Cure Log menanggapi laporan "'.$ticket->subject.'".',
            route('tickets.show', $ticket->id, false)
        )));

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', 'Tanggapan terkirim ke pengguna.');
    }

    public function close(Ticket $ticket)
    {
        $ticket->forceFill(['status' => Ticket::CLOSED])->save();

        return redirect()
            ->route('admin.tickets.show', $ticket)
            ->with('success', 'Laporan ditandai selesai.');
    }
}
