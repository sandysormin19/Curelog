@extends('layouts.app')

@section('title', 'Admin Premium')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Metrik Bisnis'])

    <div class="medication-alert" role="note">
        <strong>Simulasi.</strong>
        Pendapatan di bawah berasal dari pembayaran simulasi, bukan uang sungguhan.
    </div>

    <section class="profile-card adherence-summary">

        <div class="adherence-hero">
            <strong>{{ $conversion }}%</strong>
            <span>Konversi premium</span>
        </div>

        <dl class="adherence-tiles">

            <div>
                <dt>Total pengguna</dt>
                <dd>{{ $users }}</dd>
            </div>

            <div>
                <dt>Premium aktif</dt>
                <dd>{{ $premium }}</dd>
            </div>

            <div>
                <dt>Pengguna aktif 30 hari</dt>
                <dd>{{ $activeUsers }}</dd>
            </div>

            <div>
                <dt>Retensi</dt>
                <dd>{{ $retention === null ? '-' : $retention.'%' }}</dd>
            </div>

            <div>
                <dt>Kepatuhan 30 hari</dt>
                <dd>{{ $adherence === null ? '-' : $adherence.'%' }}</dd>
            </div>

            <div>
                <dt>Lewat referral</dt>
                <dd>{{ $referred }}</dd>
            </div>

        </dl>

    </section>


    <section class="profile-card">

        <div class="profile-card-heading">

            <h2>Pendapatan Simulasi</h2>

        </div>

        <dl class="adherence-tiles">

            <div>
                <dt>Langganan premium</dt>
                <dd>{{ \App\Models\DrugPrice::rupiah($revenue) }}</dd>
            </div>

            <div>
                <dt>Komisi pembelian obat</dt>
                <dd>{{ \App\Models\DrugPrice::rupiah($commission) }}</dd>
            </div>

            <div>
                <dt>Listing berbayar</dt>
                <dd>{{ \App\Models\DrugPrice::rupiah($listingRevenue) }}</dd>
            </div>

        </dl>

    </section>


    <section class="profile-card">

        @if ($payments->isEmpty())

            <p class="dose-empty">Belum ada pembayaran simulasi.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Pengguna</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col" class="numeric">Jumlah</th>
                            <th scope="col">Berlaku Sampai</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($payments as $payment)

                            <tr>
                                <th scope="row">{{ $payment->user->name }}</th>
                                <td>{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                                <td class="numeric">{{ \App\Models\DrugPrice::rupiah($payment->amount) }}</td>
                                <td>{{ $payment->period_end->format('d/m/Y') }}</td>
                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @include('partials.pager', ['paginator' => $payments])

        @endif

    </section>

</div>

@endsection
