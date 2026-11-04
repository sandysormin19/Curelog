@extends('layouts.app')

@section('title', 'Keluarga')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            KELUARGA
        </span>

        <h1>
            Keluarga
        </h1>

        <p>
            Pantau obat orang tua dari jauh, atau izinkan keluarga memantau obat Anda.
        </p>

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


    {{-- =====================================================
         PATIENTS
    ====================================================== --}}

    @foreach ($patients as $patient)

        @php($taken = $patient['doses']->where('status', \App\Models\DoseLog::TAKEN)->count())
        @php($missed = $patient['doses']->where('status', \App\Models\DoseLog::MISSED)->count())

        <section class="profile-card">

            <div class="care-patient-top">

                <div>

                    <span class="profile-card-label">
                        ORANG TUA YANG DIPANTAU
                    </span>

                    <h2>{{ $patient['user']->name }}</h2>

                    @if ($patient['user']->healthProfile)
                        <p class="care-patient-meta">
                            {{ $patient['user']->healthProfile->age() }} tahun
                            @if ($patient['user']->healthProfile->conditions)
                                · {{ $patient['user']->healthProfile->conditions }}
                            @endif
                        </p>
                    @else
                        <p class="care-patient-meta">Profil kesehatan belum diisi.</p>
                    @endif

                </div>

                <div class="care-stats">

                    <div>
                        <strong>{{ $patient['adherence']['percent'] === null ? '-' : $patient['adherence']['percent'].'%' }}</strong>
                        <span>Kepatuhan {{ \App\Services\AdherenceReport::DAYS }} hari</span>
                    </div>

                    <div>
                        <strong>{{ $taken }}/{{ $patient['doses']->count() }}</strong>
                        <span>Diminum hari ini</span>
                    </div>

                    <div @class(['care-stat-alert' => $missed > 0])>
                        <strong>{{ $missed }}</strong>
                        <span>Terlewat</span>
                    </div>

                </div>

            </div>


            @if ($patient['lowStock']->isNotEmpty())

                <div class="medication-alert">
                    <strong>Stok hampir habis:</strong>
                    @foreach ($patient['lowStock'] as $medication)
                        <a href="{{ route('prices.index', ['q' => $medication->name]) }}">{{ $medication->name }}</a>@unless ($loop->last), @endunless
                    @endforeach
                </div>

            @endif


            @if ($patient['doses']->isEmpty())

                <p class="dose-empty">Tidak ada jadwal obat hari ini.</p>

            @else

                <ol class="dose-list">

                    @foreach ($patient['doses'] as $dose)

                        <li class="dose-item dose-{{ $dose['status'] }}">

                            <time>{{ $dose['schedule']->time }}@if ($dose['scheduledAt']->isYesterday())<small>kemarin</small>@endif</time>

                            <div class="dose-info">

                                <strong>{{ $dose['medication']->name }}</strong>

                                <span class="dose-status">
                                    @switch($dose['status'])
                                        @case(\App\Models\DoseLog::TAKEN)
                                            Sudah diminum pukul {{ $dose['log']->taken_at->format('H:i') }}
                                            @break
                                        @case(\App\Models\DoseLog::SNOOZED)
                                            Ditunda sampai {{ $dose['log']->snoozed_until->format('H:i') }}
                                            @break
                                        @case(\App\Models\DoseLog::MISSED)
                                            Terlewat
                                            @break
                                        @case(\App\Services\DoseTracker::DUE)
                                            Belum dikonfirmasi
                                            @break
                                        @default
                                            Terjadwal
                                    @endswitch
                                </span>

                            </div>

                        </li>

                    @endforeach

                </ol>

            @endif


            <div class="care-actions">

                <form method="POST" action="{{ route('care.manage', $patient['user']->id) }}">
                    @csrf

                    <button type="submit" class="btn btn-primary btn-small">
                        Kelola Obat
                    </button>
                </form>

                <a href="{{ route('care.adherence', $patient['user']->id) }}" class="btn btn-outline btn-small">
                    Kepatuhan
                </a>

                <a href="{{ route('care.health.edit', $patient['user']->id) }}" class="btn btn-outline btn-small">
                    Profil Kesehatan
                </a>

                <form
                    method="POST"
                    action="{{ route('care.patients.destroy', $patient['user']->id) }}"
                    data-confirm="Putuskan tautan dengan {{ $patient['user']->name }}? Anda tidak bisa lagi memantau obatnya."
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-danger btn-small">
                        Putuskan
                    </button>
                </form>

            </div>

        </section>

    @endforeach


    <section class="profile-card care-referral">

        <span class="profile-card-label">AJAK KELUARGA</span>

        <p class="advice-text">
            Bagikan tautan ini untuk mengajak keluarga mendaftar.
            Tautan ini tidak memberi akses ke data kesehatan Anda.
        </p>

        <input
            type="text"
            readonly
            aria-label="Tautan ajakan"
            value="{{ route('register', ['ref' => auth()->user()->referralCode()]) }}"
            onclick="this.select()"
        >

        <small class="ticket-meta">{{ auth()->user()->referrals()->count() }} orang mendaftar lewat tautan Anda.</small>

    </section>


    <div class="care-grid">

        {{-- =====================================================
             REDEEM CODE (CAREGIVER)
        ====================================================== --}}

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <span class="profile-card-label">
                        UNTUK ANAK / CAREGIVER
                    </span>

                    <h2>Hubungkan Orang Tua</h2>

                    <p>
                        Minta kode undangan dari akun orang tua Anda, lalu masukkan di sini.
                    </p>

                </div>

            </div>

            <form method="POST" action="{{ route('care.redeem') }}" class="profile-form">

                @csrf

                <div class="profile-field">

                    <label for="code">Kode Undangan</label>

                    <input
                        type="text"
                        id="code"
                        name="code"
                        value="{{ old('code') }}"
                        maxlength="20"
                        autocomplete="off"
                        placeholder="Contoh: ABCD-EFGH"
                        required
                    >

                </div>

                <div class="profile-form-actions">

                    <button type="submit" class="btn btn-primary">
                        Hubungkan
                    </button>

                </div>

            </form>

        </section>


        {{-- =====================================================
             INVITE (PATIENT)
        ====================================================== --}}

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <span class="profile-card-label">
                        UNTUK ORANG TUA / PASIEN
                    </span>

                    <h2>Izinkan Keluarga Memantau</h2>

                    <p>
                        Siapa pun yang memakai kode ini bisa melihat dan mengubah
                        data kesehatan serta obat Anda. Bagikan hanya kepada keluarga
                        yang Anda percaya.
                    </p>

                </div>

            </div>


            @if ($invite)

                <div class="care-code">

                    <strong>{{ $invite->displayCode() }}</strong>

                    <span>
                        Berlaku sampai {{ $invite->expires_at->format('d/m/Y H:i') }},
                        dan hanya bisa dipakai sekali.
                    </span>

                </div>

                <form method="POST" action="{{ route('care.invite.destroy') }}">
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-outline btn-small">
                        Batalkan Kode
                    </button>
                </form>

            @else

                <form method="POST" action="{{ route('care.invite.store') }}">
                    @csrf

                    <button type="submit" class="btn btn-primary">
                        Buat Kode Undangan
                    </button>
                </form>

            @endif


            @if ($caregivers->isNotEmpty())

                <h3 class="care-subheading">Keluarga yang punya akses</h3>

                <ul class="care-caregivers">

                    @foreach ($caregivers as $caregiver)

                        <li>

                            <span>
                                <strong>{{ $caregiver->name }}</strong>
                                {{ $caregiver->email }}
                            </span>

                            <form
                                method="POST"
                                action="{{ route('care.caregivers.destroy', $caregiver->id) }}"
                                data-confirm="Cabut akses {{ $caregiver->name }}?"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-danger btn-small">
                                    Cabut
                                </button>
                            </form>

                        </li>

                    @endforeach

                </ul>

            @endif

        </section>

    </div>

</div>

@endsection
