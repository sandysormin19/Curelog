@extends('layouts.app')

@section('title', 'Bandingkan Harga')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            HARGA OBAT
        </span>

        <h1>
            Bandingkan Harga
        </h1>

        <p>
            Hanya harga yang sudah divalidasi apoteker yang ditampilkan.
            <a href="{{ route('orders.index') }}">Lihat pesanan saya</a>
        </p>

    </div>


    @include('partials.flash')
    @include('partials.sample-notice')


    <form method="GET" action="{{ route('prices.index') }}" class="price-filter">

        <div class="profile-field">

            <label for="q">Nama Obat</label>

            <input
                type="search"
                id="q"
                name="q"
                value="{{ $q }}"
                maxlength="100"
                placeholder="Contoh: Metformin"
            >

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

    </form>


    @if ($drugs->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Harga tidak ditemukan</h2>

            <p>
                Coba nama obat lain atau pilih semua kota.
            </p>

        </section>

    @else

        <div class="medication-grid">

            @foreach ($drugs as $drug)

                <a
                    href="{{ route('prices.show', array_filter(['drug' => $drug->id, 'city' => $city])) }}"
                    class="profile-card price-card"
                >

                    <h2>{{ $drug->label() }}</h2>

                    <p>{{ $drug->package }}</p>

                    <dl class="medication-facts">

                        <div>
                            <dt>Harga terendah</dt>
                            <dd>{{ \App\Models\DrugPrice::rupiah($drug->lowest_price) }}</dd>
                        </div>

                        <div>
                            <dt>Harga rata-rata</dt>
                            <dd>{{ \App\Models\DrugPrice::rupiah(round($drug->average_price)) }}</dd>
                        </div>

                    </dl>

                    <span class="price-card-link">
                        Bandingkan {{ $drug->price_count }} apotek →
                    </span>

                </a>

            @endforeach

        </div>

        @include('partials.pager', ['paginator' => $drugs])

    @endif

</div>

@endsection
