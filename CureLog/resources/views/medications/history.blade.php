@extends('layouts.app')

@section('title', 'Riwayat Minum Obat')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            {{ \App\Services\DoseTracker::HISTORY_DAYS }} HARI TERAKHIR
        </span>

        <h1>
            Riwayat Minum Obat
        </h1>

        @if ($carePatient)
            <p>Riwayat milik {{ $carePatient->name }}.</p>
        @endif

    </div>


    @forelse ($days as $date => $logs)

        <section class="profile-card">

            <div class="profile-card-heading">

                <h2>
                    {{ \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') }}
                </h2>

            </div>

            <ol class="dose-list">

                @foreach ($logs->sortBy('scheduled_at') as $log)

                    <li class="dose-item dose-{{ $log->status }}">

                        <time>{{ $log->scheduled_at->format('H:i') }}</time>

                        <div class="dose-info">

                            <strong>{{ $log->medication->name }}</strong>

                            <span class="dose-status">
                                @switch($log->status)
                                    @case(\App\Models\DoseLog::TAKEN)
                                        Sudah diminum pukul {{ $log->taken_at->format('H:i') }}
                                        @if ($log->confirmed_by && $log->confirmed_by !== $log->medication->user_id)
                                            (dikonfirmasi {{ $log->confirmedBy?->name }})
                                        @endif
                                        @break
                                    @case(\App\Models\DoseLog::SNOOZED)
                                        Ditunda
                                        @break
                                    @default
                                        Terlewat
                                @endswitch
                            </span>

                        </div>

                    </li>

                @endforeach

            </ol>

        </section>

    @empty

        <section class="profile-card medication-empty">

            <h2>Belum ada riwayat</h2>

            <p>
                Riwayat muncul setelah dosis dikonfirmasi atau terlewat.
            </p>

        </section>

    @endforelse


    <div class="profile-back">

        <a href="{{ route('medications.index') }}">
            ← Kembali ke Obat Saya
        </a>

    </div>

</div>

@endsection
