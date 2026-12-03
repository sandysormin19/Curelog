@extends('layouts.app')

@section('title', 'Pengaduan & Saran')

@section('content')

<div class="container profile-container">

    <div class="medication-heading">

        <div class="profile-heading">

            <span class="eyebrow">
                BANTUAN
            </span>

            <h1>
                Pengaduan &amp; Saran
            </h1>

            <p>
                Laporan hanya bisa dilihat oleh Anda dan admin Cure Log.
            </p>

        </div>

        <div class="medication-heading-actions">

            <a href="{{ route('tickets.create') }}" class="btn btn-primary">
                + Buat Laporan
            </a>

        </div>

    </div>


    @include('partials.flash')


    @if ($tickets->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Belum ada laporan</h2>

            <p>
                Sampaikan masalah, data yang salah, atau saran Anda.
            </p>

        </section>

    @else

        <section class="profile-card">

            <ul class="notification-list">

                @foreach ($tickets as $ticket)

                    <li>

                        <a href="{{ route('tickets.show', $ticket->id) }}">

                            <strong>{{ $ticket->subject }}</strong>

                            <span>{{ $ticket->categoryLabel() }} · {{ $ticket->statusLabel() }}</span>

                            <time>{{ $ticket->created_at->format('d/m/Y H:i') }}</time>

                        </a>

                    </li>

                @endforeach

            </ul>

            @include('partials.pager', ['paginator' => $tickets])

        </section>

    @endif

</div>

@endsection
