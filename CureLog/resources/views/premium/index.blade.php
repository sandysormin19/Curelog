@extends('layouts.app')

@section('title', 'Paket Premium')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            PAKET
        </span>

        <h1>
            Paket Premium
        </h1>

        <p>
            Pengingat, peringatan darurat, dan riwayat minum obat selalu gratis untuk semua pengguna.
        </p>

    </div>


    <div class="medication-alert" role="note">
        <strong>Simulasi.</strong>
        Tombol langganan hanya untuk demo: tidak ada uang yang ditarik, dan tidak ada data pembayaran yang diminta.
    </div>


    @include('partials.flash')


    <div class="care-grid plan-grid">

        <section @class(['profile-card', 'plan-card', 'plan-current' => ! $user->isPremium() && ! $viaFamily])>

            <span class="profile-card-label">GRATIS</span>

            <h2>Rp 0</h2>

            <ul>
                <li>Maksimal {{ config('curelog.premium.free_medications') }} obat</li>
                <li>Maksimal {{ config('curelog.premium.free_caregivers') }} keluarga per akun</li>
                <li>Pengingat, konfirmasi, dan riwayat</li>
                <li>Dashboard kepatuhan</li>
                <li>Bandingkan harga dan cek keluhan</li>
            </ul>

        </section>


        <section @class(['profile-card', 'plan-card', 'plan-current' => $user->isPremium() || $viaFamily])>

            <span class="profile-card-label">PREMIUM</span>

            <h2>
                {{ \App\Models\DrugPrice::rupiah(config('curelog.premium.price')) }}
                <small>/ {{ config('curelog.premium.days') }} hari</small>
            </h2>

            <ul>
                <li>Obat tanpa batas</li>
                <li>Keluarga tanpa batas</li>
                <li>Berlaku juga untuk orang tua yang Anda pantau</li>
                <li>Semua fitur paket gratis</li>
            </ul>

            @if ($user->isPremium())

                <p class="plan-status">
                    Aktif sampai <strong>{{ $user->premium_until->format('d/m/Y') }}</strong>.
                </p>

            @elseif ($viaFamily)

                <p class="plan-status">
                    Aktif lewat paket milik <strong>{{ $viaFamily->name }}</strong>.
                </p>

            @endif

            <form method="POST" action="{{ route('premium.subscribe') }}">
                @csrf

                <button type="submit" class="btn btn-primary">
                    {{ $user->isPremium() ? 'Perpanjang (Simulasi)' : 'Langganan (Simulasi)' }}
                </button>
            </form>

            @if ($user->isPremium())

                <form
                    method="POST"
                    action="{{ route('premium.end') }}"
                    class="plan-end"
                    data-confirm="Akhiri premium sekarang? Sisa masa aktif simulasi akan hilang."
                >
                    @csrf
                    @method('DELETE')

                    <button type="submit" class="btn btn-outline btn-small">
                        Akhiri Premium
                    </button>
                </form>

            @endif

        </section>

    </div>


    <p class="advice-caution">
        Jika premium berakhir, obat dan keluarga yang sudah ada tetap aktif dan pengingatnya tetap berjalan.
        Hanya penambahan baru yang dibatasi.
    </p>


    @if ($payments->isNotEmpty())

        <section class="profile-card">

            <div class="profile-card-heading">

                <h2>Riwayat Simulasi Pembayaran</h2>

            </div>

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col" class="numeric">Jumlah</th>
                            <th scope="col">Berlaku Sampai</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($payments as $payment)

                            <tr>
                                <th scope="row">{{ $payment->created_at->format('d/m/Y H:i') }}</th>
                                <td class="numeric">{{ \App\Models\DrugPrice::rupiah($payment->amount) }}</td>
                                <td>{{ $payment->period_end->format('d/m/Y') }}</td>
                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </section>

    @endif

</div>

@endsection
