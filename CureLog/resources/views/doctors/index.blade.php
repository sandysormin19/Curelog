@extends('layouts.app')

@section('title', 'Cari Dokter')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            DOKTER &amp; RUMAH SAKIT
        </span>

        <h1>
            Cari Dokter
        </h1>

        <p>
            Hanya data yang sudah divalidasi admin yang ditampilkan.
            Hubungi fasilitas kesehatan untuk memastikan jadwal praktik.
        </p>

    </div>


    @include('partials.health-sample-notice')


    <form method="GET" action="{{ route('doctors.index') }}" class="price-filter">

        <div class="profile-field">

            <label for="specialty">Spesialisasi</label>

            <select id="specialty" name="specialty">

                <option value="">Semua spesialisasi</option>

                @foreach ($specialties as $option)
                    <option value="{{ $option }}" @selected($specialty === $option)>{{ $option }}</option>
                @endforeach

            </select>

        </div>

        <div class="profile-field">

            <label for="city">Kota</label>

            <select id="city" name="city">

                <option value="">Semua kota</option>

                @foreach ($cities as $option)
                    <option value="{{ $option }}" @selected($city === $option)>{{ $option }}</option>
                @endforeach

            </select>

        </div>

        <button type="submit" class="btn btn-primary">
            Cari
        </button>

        @include('partials.nearby-button')

    </form>

    @if ($near)
        <p class="advice-caution">Diurutkan dari jarak garis lurus terdekat. Lokasi Anda tidak disimpan.</p>
    @endif


    @if ($providers->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Tidak ditemukan</h2>

            <p>
                Belum ada data untuk pilihan ini. Coba kota atau spesialisasi lain.
            </p>

        </section>

    @else

        <section class="profile-card">

            <ul class="price-list">

                @foreach ($providers as $provider)

                    <li>

                        <div class="price-info">

                            <strong>{{ $provider->name }}</strong>

                            <span>
                                {{ \App\Models\HealthProvider::TYPES[$provider->type] ?? $provider->type }}
                                · {{ $provider->specialty }}
                            </span>

                            <span>{{ $provider->address }}, {{ $provider->city }}</span>

                            @if ($provider->phone)
                                <span>Telepon: {{ $provider->phone }}</span>
                            @endif

                            @if ($near && $provider->distance_km !== null)
                                <span>Sekitar {{ number_format($provider->distance_km, 1, ',', '.') }} km</span>
                            @endif

                        </div>

                        @if ($provider->isSponsoredNow())
                            <span class="medication-badge low">Sponsor</span>
                        @endif

                    </li>

                @endforeach

            </ul>

            @include('partials.pager', ['paginator' => $providers])

        </section>

        @if ($providers->getCollection()->contains(fn ($provider) => $provider->isSponsoredNow()))
            <p class="advice-caution">
                Label "Sponsor" menandakan listing berbayar{{ $near ? '' : ' yang ditampilkan lebih dulu' }}, bukan rekomendasi medis.
            </p>
        @endif

    @endif

</div>

@endsection
