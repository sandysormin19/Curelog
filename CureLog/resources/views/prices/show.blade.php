@extends('layouts.app')

@section('title', 'Harga '.$drug->label())

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            HARGA OBAT
        </span>

        <h1>
            {{ $drug->label() }}
        </h1>

        <p>
            {{ $drug->package }}. Harga dapat berubah, konfirmasi ke apotek sebelum membeli.
            Pesanan masih simulasi: tidak ada pembayaran, dan obat dibayar serta diambil di apotek.
            @unless ($drug->is_otc)
                <strong>Obat ini memerlukan resep dokter saat diambil.</strong>
            @endunless
        </p>

    </div>


    @include('partials.sample-notice')


    <form method="GET" action="{{ route('prices.show', $drug->id) }}" class="price-filter">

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
            Terapkan
        </button>

        @include('partials.nearby-button')

    </form>

    @if ($near)
        <p class="advice-caution">Diurutkan dari jarak garis lurus terdekat. Lokasi Anda tidak disimpan.</p>
    @endif


    @if ($prices->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Belum ada harga</h2>

            <p>
                Belum ada harga tervalidasi untuk obat ini pada pilihan tersebut.
            </p>

        </section>

    @else

        <section class="profile-card adherence-summary">

            <dl class="adherence-tiles">

                <div>
                    <dt>Harga terendah</dt>
                    <dd>{{ \App\Models\DrugPrice::rupiah($lowest) }}</dd>
                </div>

                <div>
                    <dt>Harga rata-rata</dt>
                    <dd>{{ \App\Models\DrugPrice::rupiah($average) }}</dd>
                </div>

                <div>
                    <dt>Selisih tertinggi dan terendah</dt>
                    <dd>{{ \App\Models\DrugPrice::rupiah($highest - $lowest) }}</dd>
                </div>

            </dl>

        </section>


        <section class="profile-card">

            <ol class="price-list">

                @foreach ($prices as $price)

                    <li>

                        <div class="price-info">

                            <strong>{{ $price->pharmacy->name }}</strong>

                            <span>{{ $price->pharmacy->address }}, {{ $price->pharmacy->city }}</span>

                            @if ($price->pharmacy->phone)
                                <span>Telepon: {{ $price->pharmacy->phone }}</span>
                            @endif

                            <span>Divalidasi {{ $price->validated_at->format('d/m/Y') }}</span>

                            @if ($near && $price->distance_km !== null)
                                <span>Sekitar {{ number_format($price->distance_km, 1, ',', '.') }} km</span>
                            @endif

                            {{-- Alamat contoh itu fiktif, jadi tautan peta baru muncul untuk data sungguhan. --}}
                            @unless (config('curelog.sample_prices'))
                                <a href="{{ $price->pharmacy->mapUrl() }}" target="_blank" rel="noopener noreferrer">
                                    Lihat di peta
                                </a>
                            @endunless

                        </div>

                        <div class="price-amount">

                            <strong>{{ \App\Models\DrugPrice::rupiah($price->price) }}</strong>

                            @if ($price->price === $lowest)
                                <span class="medication-badge">Termurah</span>
                            @endif

                            <form method="POST" action="{{ route('orders.store') }}" class="order-form">
                                @csrf

                                <input type="hidden" name="price_id" value="{{ $price->id }}">

                                <input
                                    type="number"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="20"
                                    aria-label="Jumlah kemasan di {{ $price->pharmacy->name }}"
                                    required
                                >

                                <button type="submit" class="btn btn-outline btn-small">Pesan</button>
                            </form>

                        </div>

                    </li>

                @endforeach

            </ol>

        </section>

    @endif


    <div class="profile-back">

        <a href="{{ route('prices.index') }}">
            ← Kembali ke daftar harga
        </a>

    </div>

</div>

@endsection
