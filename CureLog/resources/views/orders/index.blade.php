@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            PEMBELIAN OBAT
        </span>

        <h1>
            Pesanan Saya
        </h1>

    </div>


    <div class="medication-alert" role="note">
        <strong>Simulasi.</strong>
        Pesanan tidak benar-benar dikirim ke apotek, dan tidak ada pembayaran di aplikasi.
    </div>


    @include('partials.flash')


    @if ($orders->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Belum ada pesanan</h2>

            <p>Bandingkan harga obat lalu pilih apotek untuk memesan.</p>

            <a href="{{ route('prices.index') }}" class="btn btn-primary">Bandingkan Harga</a>

        </section>

    @else

        <section class="profile-card">

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Obat</th>
                            <th scope="col">Apotek</th>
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
                                    <small>
                                        {{ $order->quantity }} kemasan · {{ $order->created_at->format('d/m/Y H:i') }}
                                        @if ($order->patient_id !== $order->user_id && $order->patient)
                                            · untuk {{ $order->patient->name }}
                                        @endif
                                    </small>
                                    @if ($order->requires_prescription)
                                        <small>Perlu resep dokter saat diambil.</small>
                                    @endif
                                </th>

                                <td>{{ $order->pharmacy_name }}</td>

                                <td class="numeric">{{ \App\Models\DrugPrice::rupiah($order->total) }}</td>

                                <td>{{ $order->statusLabel() }}</td>

                                <td>
                                    @if ($order->status === \App\Models\Order::PLACED)
                                        <form
                                            method="POST"
                                            action="{{ route('orders.cancel', $order->id) }}"
                                            data-confirm="Batalkan pesanan {{ $order->drug_name }}?"
                                        >
                                            @csrf
                                            <button type="submit" class="btn btn-outline btn-small">Batalkan</button>
                                        </form>
                                    @endif
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @include('partials.pager', ['paginator' => $orders])

        </section>

    @endif

</div>

@endsection
