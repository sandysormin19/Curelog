@extends('layouts.app')

@section('title', 'Laporan')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $ticket->subject])

    <section class="profile-card">

        <div class="care-patient-top">

            <div>

                <span class="profile-card-label">{{ $ticket->categoryLabel() }}</span>

                <p class="care-patient-meta">
                    {{ $ticket->user->name }} · {{ $ticket->user->email }}
                    · {{ $ticket->created_at->format('d/m/Y H:i') }}
                </p>

            </div>

            <span @class(['medication-badge', 'low' => $ticket->status === \App\Models\Ticket::OPEN])>
                {{ $ticket->statusLabel() }}
            </span>

        </div>

        <p class="ticket-text">{{ $ticket->message }}</p>

    </section>


    @foreach ($ticket->messages as $message)

        <section class="profile-card">

            <span class="profile-card-label">
                {{ $message->from_admin ? 'TANGGAPAN ADMIN' : 'BALASAN PENGGUNA' }}
            </span>

            <p class="ticket-text">{{ $message->body }}</p>

            <small class="ticket-meta">
                {{ $message->user?->name }} · {{ $message->created_at->format('d/m/Y H:i') }}
            </small>

        </section>

    @endforeach


    <section class="profile-card">

        <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="profile-form">

            @csrf
            @method('PUT')

            <div class="profile-field">

                <label for="reply">Tanggapan</label>

                <textarea id="reply" name="reply" rows="5" maxlength="2000" required>{{ old('reply') }}</textarea>

                @if ($ticket->replied_at)
                    <small>
                        Terakhir ditanggapi {{ $ticket->replied_at->format('d/m/Y H:i') }}
                        @if ($ticket->responder)
                            oleh {{ $ticket->responder->name }}
                        @endif
                    </small>
                @endif

                <small>Pengguna menerima notifikasi setiap kali tanggapan dikirim.</small>

            </div>

            <div class="profile-form-actions">

                <button type="submit" class="btn btn-primary">Kirim Tanggapan</button>

            </div>

        </form>

        @unless ($ticket->status === \App\Models\Ticket::CLOSED)

            <form method="POST" action="{{ route('admin.tickets.close', $ticket) }}" class="ticket-close">
                @csrf

                <button type="submit" class="btn btn-outline btn-small">Tandai Selesai</button>
            </form>

        @endunless

    </section>


    <div class="profile-back">

        <a href="{{ route('admin.tickets.index') }}">
            ← Kembali ke daftar laporan
        </a>

    </div>

</div>

@endsection
