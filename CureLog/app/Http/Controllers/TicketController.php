<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CareReminder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        return view('tickets.index', [
            'tickets' => $request->user()->tickets()->latest()->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('tickets.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            [
                'category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))],
                'subject' => ['required', 'string', 'max:150'],
                'message' => ['required', 'string', 'min:10', 'max:2000'],
            ],
            [
                'category.required' => 'Jenis laporan wajib dipilih.',
                'category.in' => 'Jenis laporan tidak valid.',
                'subject.required' => 'Judul wajib diisi.',
                'subject.max' => 'Judul maksimal 150 karakter.',
                'message.required' => 'Isi laporan wajib diisi.',
                'message.min' => 'Isi laporan minimal 10 karakter.',
                'message.max' => 'Isi laporan maksimal 2000 karakter.',
            ]
        );

        // Selalu atas nama akun yang login, juga saat caregiver sedang mengelola akun orang tua.
        $ticket = $request->user()->tickets()->create($validated);

        $this->notifyAdmins($ticket, $request->user());

        return redirect()
            ->route('tickets.show', $ticket->id)
            ->with('success', 'Laporan terkirim. Tanggapan akan muncul di halaman ini dan di Notifikasi.');
    }

    /**
     * Mencari lewat akun yang login agar laporan milik orang lain menghasilkan 404.
     */
    public function show(Request $request, int $ticket)
    {
        return view('tickets.show', [
            'ticket' => $request->user()->tickets()->with('messages')->findOrFail($ticket),
        ]);
    }

    /**
     * Balasan pengguna membuka kembali laporan agar admin melihatnya lagi.
     */
    public function reply(Request $request, int $ticket)
    {
        $ticket = $request->user()->tickets()->findOrFail($ticket);

        $validated = $request->validate(
            ['body' => ['required', 'string', 'max:2000']],
            [
                'body.required' => 'Balasan wajib diisi.',
                'body.max' => 'Balasan maksimal 2000 karakter.',
            ]
        );

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'from_admin' => false,
            'body' => $validated['body'],
        ]);

        $ticket->forceFill(['status' => Ticket::OPEN])->save();

        $this->notifyAdmins($ticket, $request->user());

        return redirect()
            ->route('tickets.show', $ticket->id)
            ->with('success', 'Balasan terkirim.');
    }

    private function notifyAdmins(Ticket $ticket, User $sender): void
    {
        $admins = User::query()->where('is_admin', true)->whereKeyNot($sender->id)->get();

        foreach ($admins as $admin) {
            // Laporan sudah tersimpan, jadi email yang gagal tidak boleh menggagalkan permintaan ini.
            rescue(fn () => $admin->notify(new CareReminder(
                'Laporan baru: '.$ticket->categoryLabel(),
                $sender->name.' mengirim laporan "'.$ticket->subject.'".',
                route('admin.tickets.show', $ticket, false)
            )));
        }
    }
}
