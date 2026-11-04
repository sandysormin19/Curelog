@extends('layouts.app')

@section('title', $carePatient ? 'Obat '.$carePatient->name : 'Obat Saya')

@section('content')

<div class="container medication-container">

    <div class="medication-heading">

        <div class="profile-heading">

            <span class="eyebrow">
                JADWAL & STOK
            </span>

            <h1>
                {{ $carePatient ? 'Obat '.$carePatient->name : 'Obat Saya' }}
            </h1>

            <p>
                Kelola jadwal minum dan pantau sisa stok obat.
            </p>

        </div>

        <div class="medication-heading-actions">

            <a href="{{ route('adherence.index') }}" class="btn btn-outline">
                Kepatuhan
            </a>

            <a href="{{ route('doses.history') }}" class="btn btn-outline">
                Riwayat
            </a>

            <a href="{{ route('medications.create') }}" class="btn btn-primary">
                + Tambah Obat
            </a>

        </div>

    </div>


    @if (session('success'))

        <div class="profile-success">
            <span>✓</span>
            <span>{{ session('success') }}</span>
        </div>

    @endif


    @if ($errors->any())

        <div class="profile-error">

            <strong>Terjadi kesalahan</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif


    @unless ($hasPremium)

        <p @class(['plan-note', 'plan-note-full' => ! $canAdd])>
            Paket gratis: {{ $medications->count() }} dari {{ config('curelog.premium.free_medications') }} obat.
            @unless ($canAdd)
                Batas tercapai, tetapi semua obat dan pengingat yang ada tetap berjalan.
            @endunless
            <a href="{{ route('premium.index') }}">Lihat paket premium</a>
        </p>

    @endunless


    @if ($lowStock->isNotEmpty())

        <div class="medication-alert" role="status">

            <strong>Stok hampir habis</strong>

            <ul>
                @foreach ($lowStock as $medication)
                    <li>
                        {{ $medication->name }}:
                        @if ($medication->daysLeft() === 0)
                            stok tidak cukup untuk hari ini
                        @else
                            cukup untuk {{ $medication->daysLeft() }} hari lagi
                        @endif
                        ·
                        <a href="{{ route('prices.index', ['q' => $medication->name]) }}">Bandingkan harga</a>
                    </li>
                @endforeach
            </ul>

        </div>

    @endif


    @if ($medications->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Belum ada obat</h2>

            <p>
                Tambahkan obat pertama beserta jam minum dan jumlah stoknya.
            </p>

            <a href="{{ route('medications.create') }}" class="btn btn-primary">
                Tambah Obat
            </a>

        </section>

    @else

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <span class="profile-card-label">
                        {{ now()->format('d/m/Y') }}
                    </span>

                    <h2>
                        Jadwal Hari Ini
                    </h2>

                </div>

            </div>

            @if ($todayDoses->isEmpty())

                <p class="dose-empty">
                    Tidak ada dosis lagi hari ini. Jadwal baru mulai dari jam minum berikutnya.
                </p>

            @else

                <ol class="dose-list">

                    @foreach ($todayDoses as $dose)

                        <li class="dose-item dose-{{ $dose['status'] }}">

                            <time>{{ $dose['schedule']->time }}@if ($dose['scheduledAt']->isYesterday())<small>kemarin</small>@endif</time>

                            <div class="dose-info">

                                <strong>{{ $dose['medication']->name }}</strong>

                                <span>
                                    {{ $dose['medication']->dosage }} · {{ $dose['medication']->doseLabel() }}
                                </span>

                                <span class="dose-status">
                                    @switch($dose['status'])
                                        @case(\App\Models\DoseLog::TAKEN)
                                            Sudah diminum pukul {{ $dose['log']->taken_at->format('H:i') }}
                                            @if ($dose['log']->confirmed_by && $dose['log']->confirmed_by !== $dose['medication']->user_id)
                                                (dikonfirmasi {{ $dose['log']->confirmedBy?->name }})
                                            @endif
                                            @break
                                        @case(\App\Models\DoseLog::SNOOZED)
                                            Ditunda sampai {{ $dose['log']->snoozed_until->format('H:i') }}
                                            @break
                                        @case(\App\Models\DoseLog::MISSED)
                                            Terlewat
                                            @break
                                        @case(\App\Services\DoseTracker::DUE)
                                            Saatnya minum
                                            @break
                                        @default
                                            Terjadwal
                                    @endswitch
                                </span>

                            </div>

                            <div class="dose-actions">

                                @if ($dose['status'] === \App\Models\DoseLog::TAKEN)

                                    <form method="POST" action="{{ route('doses.undo', $dose['schedule']->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="date" value="{{ $dose['scheduledAt']->format('Y-m-d') }}">

                                        <button type="submit" class="btn btn-outline btn-small">
                                            Batalkan
                                        </button>
                                    </form>

                                @else

                                    @if ($dose['status'] === \App\Services\DoseTracker::DUE)

                                        <form method="POST" action="{{ route('doses.snooze', $dose['schedule']->id) }}">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ $dose['scheduledAt']->format('Y-m-d') }}">

                                            <button type="submit" class="btn btn-outline btn-small">
                                                Tunda {{ \App\Services\DoseTracker::SNOOZE_MINUTES }} menit
                                            </button>
                                        </form>

                                    @endif

                                    <form method="POST" action="{{ route('doses.take', $dose['schedule']->id) }}">
                                        @csrf
                                        <input type="hidden" name="date" value="{{ $dose['scheduledAt']->format('Y-m-d') }}">

                                        <button type="submit" class="btn btn-primary btn-small">
                                            Sudah diminum
                                        </button>
                                    </form>

                                @endif

                            </div>

                        </li>

                    @endforeach

                </ol>

            @endif

        </section>


        <div class="medication-grid">

            @foreach ($medications as $medication)

                <article class="profile-card medication-card">

                    <div class="medication-card-top">

                        <div>
                            <h3>{{ $medication->name }}</h3>
                            <p>{{ $medication->dosage }}</p>
                        </div>

                        @if ($medication->isLowStock())
                            <span class="medication-badge low">Stok menipis</span>
                        @else
                            <span class="medication-badge">Stok aman</span>
                        @endif

                    </div>


                    <dl class="medication-facts">

                        <div>
                            <dt>Frekuensi</dt>
                            <dd>{{ $medication->schedules->count() }}x sehari</dd>
                        </div>

                        <div>
                            <dt>Sekali minum</dt>
                            <dd>{{ $medication->doseLabel() }}</dd>
                        </div>

                        <div>
                            <dt>Sisa stok</dt>
                            <dd>{{ $medication->stockLabel() }}</dd>
                        </div>

                        <div>
                            <dt>Cukup untuk</dt>
                            <dd>{{ $medication->daysLeft() }} hari</dd>
                        </div>

                    </dl>


                    <div class="medication-times">
                        @foreach ($medication->schedules as $schedule)
                            <span>{{ $schedule->time }}</span>
                        @endforeach
                    </div>


                    @if ($medication->notes)
                        <p class="medication-notes">{{ $medication->notes }}</p>
                    @endif


                    <form
                        method="POST"
                        action="{{ route('medications.restock', $medication->id) }}"
                        class="medication-restock"
                    >
                        @csrf
                        @method('PATCH')

                        <label for="amount-{{ $medication->id }}">
                            Tambah stok ({{ $medication->stock_unit }})
                        </label>

                        <div>
                            <input
                                type="number"
                                id="amount-{{ $medication->id }}"
                                name="amount"
                                min="0.25"
                                max="10000"
                                step="0.25"
                                placeholder="Contoh: 30"
                                required
                            >

                            <button type="submit" class="btn btn-outline btn-small">
                                Tambah
                            </button>
                        </div>
                    </form>


                    <div class="medication-actions">

                        <a href="{{ route('medications.edit', $medication->id) }}" class="btn btn-outline btn-small">
                            Ubah
                        </a>

                        <form
                            method="POST"
                            action="{{ route('medications.destroy', $medication->id) }}"
                            data-confirm="Hapus {{ $medication->name }} beserta jadwalnya?"
                        >
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-danger btn-small">
                                Hapus
                            </button>
                        </form>

                    </div>

                </article>

            @endforeach

        </div>

    @endif

</div>

@endsection
