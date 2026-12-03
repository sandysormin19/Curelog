@extends('layouts.app')

@section('title', 'Area Mitra')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            MITRA
        </span>

        <h1>
            Area Mitra
        </h1>

        <p>
            Harga dan data yang Anda kirim tampil ke pengguna setelah divalidasi apoteker Cure Log.
        </p>

    </div>


    @include('partials.flash')


    @if ($pharmacy)

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <span class="profile-card-label">APOTEK</span>

                    <h2>{{ $pharmacy->name }}</h2>

                    <p>{{ $pharmacy->address }}, {{ $pharmacy->city }}</p>

                </div>

            </div>

            <form method="POST" action="{{ route('partner.prices') }}" class="price-filter">

                @csrf
                @method('PUT')

                <div class="profile-field">

                    <label for="drug_id">Obat</label>

                    <select id="drug_id" name="drug_id" required>

                        <option value="">Pilih obat</option>

                        @foreach ($drugs as $drug)
                            <option value="{{ $drug->id }}" @selected((int) old('drug_id') === $drug->id)>
                                {{ $drug->label() }} ({{ $drug->package }})
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="profile-field">

                    <label for="price">Harga per Kemasan (Rp)</label>

                    <input type="number" id="price" name="price" value="{{ old('price') }}" min="1" max="100000000" step="1" required>

                </div>

                <button type="submit" class="btn btn-primary">Kirim Harga</button>

            </form>

            @if ($prices->isNotEmpty())

                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>
                            <tr>
                                <th scope="col">Obat</th>
                                <th scope="col" class="numeric">Harga</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($prices as $price)

                                <tr>
                                    <th scope="row">{{ $price->drug->label() }}</th>
                                    <td class="numeric">{{ \App\Models\DrugPrice::rupiah($price->price) }}</td>
                                    <td>
                                        <span @class(['medication-badge', 'low' => ! $price->validated_at])>
                                            {{ $price->validated_at ? 'Tervalidasi' : 'Menunggu validasi' }}
                                        </span>
                                    </td>
                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </section>


        <section class="profile-card">

            <div class="profile-card-heading">

                <h2>Pesanan Masuk</h2>

            </div>

            @if ($orders->isEmpty())

                <p class="dose-empty">Belum ada pesanan.</p>

            @else

                <div class="admin-table-wrap">

                    <table class="admin-table">

                        <thead>
                            <tr>
                                <th scope="col">Obat</th>
                                <th scope="col" class="numeric">Total</th>
                                <th scope="col">Status</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            @foreach ($orders as $order)

                                <tr>

                                    <th scope="row">
                                        {{ $order->drug_name }}
                                        <small>{{ $order->quantity }} kemasan · {{ $order->created_at->format('d/m/Y H:i') }}</small>
                                        @if ($order->requires_prescription)
                                            <small>Periksa resep dokter saat pengambilan.</small>
                                        @endif
                                    </th>

                                    <td class="numeric">{{ \App\Models\DrugPrice::rupiah($order->total) }}</td>

                                    <td>{{ $order->statusLabel() }}</td>

                                    <td>
                                        @if ($order->status === \App\Models\Order::PLACED)
                                            <form method="POST" action="{{ route('partner.orders.complete', $order->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-small">Tandai Selesai</button>
                                            </form>
                                        @endif
                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

            @endif

        </section>

    @endif


    @if ($provider)

        <section class="profile-card">

            <div class="care-patient-top">

                <div>

                    <span class="profile-card-label">LISTING DOKTER / KLINIK / RS</span>

                    <h2>{{ $provider->name }}</h2>

                </div>

                <span @class(['medication-badge', 'low' => ! $provider->validated_at])>
                    {{ $provider->validated_at ? 'Tervalidasi' : 'Menunggu validasi' }}
                </span>

            </div>

            <form method="POST" action="{{ route('partner.listing') }}" class="profile-form">

                @csrf
                @method('PUT')

                <div class="profile-field-row">

                    <div class="profile-field">
                        <label for="name">Nama</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $provider->name) }}" maxlength="150" required>
                    </div>

                    <div class="profile-field">
                        <label for="type">Jenis</label>
                        <select id="type" name="type" required>
                            @foreach (\App\Models\HealthProvider::TYPES as $value => $label)
                                <option value="{{ $value }}" @selected(old('type', $provider->type) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <div class="profile-field">
                    <label for="specialty">Spesialisasi</label>
                    <input type="text" id="specialty" name="specialty" value="{{ old('specialty', $provider->specialty) }}" maxlength="100" required>
                </div>

                <div class="profile-field">
                    <label for="address">Alamat</label>
                    <input type="text" id="address" name="address" value="{{ old('address', $provider->address) }}" maxlength="255" required>
                </div>

                <div class="profile-field-row">

                    <div class="profile-field">
                        <label for="city">Kota</label>
                        <input type="text" id="city" name="city" value="{{ old('city', $provider->city) }}" maxlength="100" required>
                    </div>

                    <div class="profile-field">
                        <label for="phone">Telepon (opsional)</label>
                        <input type="text" id="phone" name="phone" value="{{ old('phone', $provider->phone) }}" maxlength="30">
                    </div>

                </div>

                <div class="profile-field-row">

                    <div class="profile-field">
                        <label for="latitude">Latitude (opsional)</label>
                        <input type="number" id="latitude" name="latitude" value="{{ old('latitude', $provider->latitude) }}" min="-90" max="90" step="any">
                    </div>

                    <div class="profile-field">
                        <label for="longitude">Longitude (opsional)</label>
                        <input type="number" id="longitude" name="longitude" value="{{ old('longitude', $provider->longitude) }}" min="-180" max="180" step="any">
                    </div>

                </div>

                <div class="profile-form-actions">
                    <button type="submit" class="btn btn-primary">Simpan Data</button>
                </div>

            </form>

        </section>


        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <span class="profile-card-label">LISTING BERBAYAR (SIMULASI)</span>

                    <h2>
                        {{ \App\Models\DrugPrice::rupiah(config('curelog.listing.price')) }}
                        / {{ config('curelog.listing.days') }} hari
                    </h2>

                    <p>
                        Tampil lebih dulu dengan label "Sponsor". Tidak ada uang yang ditarik,
                        dan tidak ada data pembayaran yang diminta.
                    </p>

                </div>

            </div>

            @if ($provider->sponsored_until?->isFuture())
                <p class="plan-status">Aktif sampai <strong>{{ $provider->sponsored_until->format('d/m/Y') }}</strong>.</p>
            @endif

            <form method="POST" action="{{ route('partner.sponsor') }}" class="plan-end">
                @csrf

                <button type="submit" class="btn btn-primary">
                    {{ $provider->sponsored_until?->isFuture() ? 'Perpanjang (Simulasi)' : 'Beli Listing (Simulasi)' }}
                </button>
            </form>

        </section>

    @endif

</div>

@endsection
