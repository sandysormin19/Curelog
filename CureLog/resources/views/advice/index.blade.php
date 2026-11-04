@extends('layouts.app')

@section('title', 'Cek Keluhan')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            INFORMASI UMUM
        </span>

        <h1>
            Cek Keluhan
        </h1>

        <p>
            Informasi ini bersifat umum dan <strong>bukan pengganti diagnosis dokter</strong>.
            Keluhan yang Anda tulis tidak disimpan.
            @if ($patient)
                Disesuaikan dengan profil {{ $patient->name }}.
            @endif
        </p>

    </div>


    {{-- Tanda bahaya tampil paling atas agar terbaca tanpa perlu menggulir. --}}
    @if ($result && $result['emergency']->isNotEmpty())

        <section class="advice-emergency" role="alert">

            <h2>Segera cari pertolongan medis</h2>

            <p>
                Keluhan ini bisa menandakan kondisi serius. Segera ke IGD terdekat
                atau hubungi <strong>119</strong>. Jangan mengobati sendiri.
            </p>

            <ul>
                @foreach ($result['emergency'] as $symptom)
                    <li>{{ $symptom->advice }}</li>
                @endforeach
            </ul>

        </section>

    @else

        <div class="advice-emergency-note" role="note">
            Kondisi gawat darurat? Jangan menunggu. Segera ke IGD terdekat atau hubungi <strong>119</strong>.
        </div>

    @endif


    @include('partials.flash')
    @include('partials.health-sample-notice')


    <section class="profile-card">

        <form method="POST" action="{{ route('advice.check') }}" class="profile-form">

            @csrf

            <div class="profile-field">

                <label for="complaint">Apa keluhan yang dirasakan?</label>

                <textarea
                    id="complaint"
                    name="complaint"
                    rows="3"
                    maxlength="500"
                    placeholder="Contoh: demam dan sakit kepala sejak kemarin"
                    required
                >{{ old('complaint', $complaint) }}</textarea>

            </div>

            @if ($symptoms->isNotEmpty())

                <div class="advice-chips">

                    <span>Contoh keluhan:</span>

                    @foreach ($symptoms as $name)
                        <button type="submit" name="complaint" value="{{ $name }}" formnovalidate class="advice-chip">
                            {{ $name }}
                        </button>
                    @endforeach

                </div>

            @endif

            <div class="profile-form-actions">

                <button type="submit" class="btn btn-primary">
                    Cek Keluhan
                </button>

            </div>

        </form>

    </section>


    @if ($result)

        @if ($result['emergency']->isNotEmpty())

            {{-- Peringatan darurat sudah ditampilkan di bagian atas halaman. --}}

        @elseif (! $result['found'])

            <section class="profile-card medication-empty">

                <h2>Keluhan belum dikenali</h2>

                <p>
                    Kami tidak memiliki informasi untuk keluhan ini. Jika keluhan mengganggu
                    atau tidak membaik, sebaiknya periksakan ke dokter.
                </p>

                <a href="{{ route('doctors.index', ['specialty' => 'Dokter Umum']) }}" class="btn btn-primary">
                    Cari Dokter Umum
                </a>

            </section>

        @else

            {{-- =================================================
                 SEE A DOCTOR
            ================================================== --}}

            @foreach ($result['seeDoctor'] as $symptom)

                <section class="profile-card">

                    <div class="profile-card-heading">

                        <div>

                            <span class="medication-badge low">Sebaiknya periksa ke dokter</span>

                            <h2 class="advice-title">{{ $symptom->name }}</h2>

                        </div>

                    </div>

                    <p class="advice-text">{{ $symptom->advice }}</p>

                    @if ($symptom->warning_signs)
                        <p class="advice-warning">
                            <strong>Segera ke dokter atau IGD jika:</strong>
                            {{ $symptom->warning_signs }}
                        </p>
                    @endif

                    <a href="{{ route('doctors.index', ['specialty' => $symptom->specialty]) }}" class="btn btn-primary btn-small">
                        Cari {{ $symptom->specialty }}
                    </a>

                </section>

            @endforeach


            {{-- =================================================
                 SELF CARE
            ================================================== --}}

            @foreach ($result['selfCare'] as $item)

                <section class="profile-card">

                    <div class="profile-card-heading">

                        <div>

                            <span class="medication-badge">Informasi perawatan mandiri</span>

                            <h2 class="advice-title">{{ $item['symptom']->name }}</h2>

                        </div>

                    </div>

                    <p class="advice-text">{{ $item['symptom']->advice }}</p>

                    @if ($item['symptom']->warning_signs)
                        <p class="advice-warning">
                            <strong>Segera ke dokter atau IGD jika:</strong>
                            {{ $item['symptom']->warning_signs }}
                        </p>
                    @endif


                    @if (! $result['hasProfile'])

                        {{-- Tanpa profil, usia dan kondisi tidak bisa diperiksa, jadi obat tidak ditampilkan. --}}
                        @if ($item['symptom']->drugs->isNotEmpty())
                            <p class="advice-profile-note">
                                Informasi obat baru tampil setelah usia dan kondisi kesehatan bisa diperiksa.
                                <a href="{{ $profileUrl }}">Lengkapi profil kesehatan</a>.
                            </p>
                        @endif

                    @else

                        @if ($item['suitable'])

                            <h3 class="care-subheading">Obat bebas yang umum digunakan</h3>

                            <ul class="advice-drugs">

                                @foreach ($item['suitable'] as $drug)

                                    <li>

                                        <div>

                                            <strong>{{ $drug->label() }}</strong>

                                            <span>{{ $drug->usage_note ?: 'Ikuti aturan pakai pada kemasan atau tanyakan apoteker.' }}</span>

                                        </div>

                                        @if ($drug->lowest_price !== null)
                                            <a href="{{ route('prices.show', $drug->id) }}" class="btn btn-outline btn-small">
                                                Mulai {{ \App\Models\DrugPrice::rupiah($drug->lowest_price) }}
                                            </a>
                                        @endif

                                    </li>

                                @endforeach

                            </ul>

                            <p class="advice-caution">
                                Tanyakan apoteker atau dokter lebih dulu jika sedang hamil, menyusui,
                                memiliki alergi, atau sedang minum obat lain.
                            </p>

                        @endif

                        @foreach ($item['excluded'] as $excluded)

                            <p class="advice-warning">
                                <strong>{{ $excluded['drug']->label() }} tidak disarankan otomatis.</strong>
                                {{ $excluded['reason'] }} Tanyakan dokter atau apoteker terlebih dahulu.
                            </p>

                        @endforeach

                    @endif


                    @if ($item['symptom']->specialty)
                        <a href="{{ route('doctors.index', ['specialty' => $item['symptom']->specialty]) }}" class="advice-doctor-link">
                            Cari {{ $item['symptom']->specialty }} →
                        </a>
                    @endif

                </section>

            @endforeach

        @endif

    @endif

</div>

@endsection
