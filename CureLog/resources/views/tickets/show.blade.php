@extends('layouts.app')

@section('title', 'Laporan')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            {{ $ticket->categoryLabel() }}
        </span>

        <h1>
            {{ $ticket->subject }}
        </h1>

        <p>
            {{ $ticket->statusLabel() }} · Dikirim {{ $ticket->created_at->format('d/m/Y H:i') }}
        </p>

    </div>


    @include('partials.flash')


    <section class="profile-card">

        <span class="profile-card-label">LAPORAN ANDA</span>

        <p class="ticket-text">{{ $ticket->message }}</p>

    </section>


    @forelse ($ticket->messages as $message)

        <section class="profile-card">

            <span class="profile-card-label">{{ $message->from_admin ? 'TANGGAPAN ADMIN' : 'BALASAN ANDA' }}</span>

            <p class="ticket-text">{{ $message->body }}</p>

            <small class="ticket-meta">{{ $message->created_at->format('d/m/Y H:i') }}</small>

        </section>

    @empty

        <section class="profile-card">

            <span class="profile-card-label">TANGGAPAN ADMIN</span>

            <p class="dose-empty ticket-pending">Belum ada tanggapan.</p>

        </section>

    @endforelse


    <section class="profile-card">

        <form method="POST" action="{{ route('tickets.reply', $ticket->id) }}" class="profile-form">

            @csrf

            <div class="profile-field">

                <label for="body">Tambahkan Balasan</label>

                <textarea id="body" name="body" rows="3" maxlength="2000" required>{{ old('body') }}</textarea>

            </div>

            <div class="profile-form-actions">

                <button type="submit" class="btn btn-primary">Kirim Balasan</button>

            </div>

        </form>

    </section>


    <div class="profile-back">

        <a href="{{ route('tickets.index') }}">
            ← Kembali ke daftar laporan
        </a>

    </div>

</div>

@endsection
