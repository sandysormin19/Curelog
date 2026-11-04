@extends('layouts.app')

@section('title', $forOther ? 'Kepatuhan '.$patient->name : 'Kepatuhan Saya')

@section('content')

<div class="container medication-container">

    <div class="profile-heading">

        <span class="eyebrow">
            {{ \App\Services\AdherenceReport::DAYS }} HARI TERAKHIR
        </span>

        <h1>
            {{ $forOther ? 'Kepatuhan '.$patient->name : 'Kepatuhan Saya' }}
        </h1>

        <p>
            Dihitung dari dosis yang sudah diminum atau terlewat. Dosis yang belum waktunya tidak dihitung.
        </p>

    </div>


    @if ($report['total'] === 0)

        <section class="profile-card medication-empty">

            <h2>Belum ada data kepatuhan</h2>

            <p>
                Data muncul setelah ada dosis yang dikonfirmasi atau terlewat.
            </p>

        </section>

    @else

        {{-- =====================================================
             SUMMARY
        ====================================================== --}}

        <section class="profile-card adherence-summary">

            <div class="adherence-hero">
                <strong>{{ $report['percent'] }}%</strong>
                <span>Tingkat kepatuhan</span>
            </div>

            <dl class="adherence-tiles">

                <div>
                    <dt>Diminum</dt>
                    <dd>{{ $report['taken'] }}</dd>
                </div>

                <div>
                    <dt>Terlewat</dt>
                    <dd>{{ $report['missed'] }}</dd>
                </div>

                <div>
                    <dt>Diminum terlambat</dt>
                    <dd>{{ $report['late'] }}</dd>
                </div>

            </dl>

        </section>


        {{-- =====================================================
             TREND
        ====================================================== --}}

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <h2>Tren Harian</h2>

                    <p>Persentase dosis yang diminum setiap hari.</p>

                </div>

            </div>

            <div class="adherence-chart" id="adherence-chart">

                <div class="adherence-axis" aria-hidden="true">
                    <span style="bottom: 100%">100%</span>
                    <span style="bottom: 50%">50%</span>
                    <span style="bottom: 0">0%</span>
                </div>

                <div class="adherence-plot">

                    @foreach ($report['days'] as $day)

                        @php($summary = $day['percent'] === null
                            ? 'Tidak ada data'
                            : $day['percent'].'%, '.$day['taken'].' diminum, '.$day['missed'].' terlewat')

                        <div
                            class="adherence-column"
                            tabindex="0"
                            role="img"
                            aria-label="{{ $day['dayName'] }} {{ $day['date'] }}: {{ $summary }}"
                            data-tip-title="{{ $day['dayName'] }} {{ $day['date'] }}"
                            data-tip-body="{{ $summary }}"
                        >

                            <div class="adherence-track">

                                @if ($day['percent'] !== null)

                                    <div class="adherence-bar" style="height: {{ $day['percent'] }}%">

                                        @if ($day['labeled'])
                                            <span>{{ $day['percent'] }}%</span>
                                        @endif

                                    </div>

                                @endif

                            </div>

                            <div class="adherence-tick">
                                <strong>{{ $day['dayName'] }}</strong>
                                <span>{{ $day['date'] }}</span>
                            </div>

                        </div>

                    @endforeach

                </div>

                <div class="adherence-tooltip" id="adherence-tooltip" hidden>
                    <strong></strong>
                    <span></span>
                </div>

            </div>

            <details class="adherence-table">

                <summary>Lihat sebagai tabel</summary>

                <table>

                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Diminum</th>
                            <th scope="col">Terlewat</th>
                            <th scope="col">Kepatuhan</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($report['days'] as $day)

                            <tr>
                                <th scope="row">{{ $day['dayName'] }} {{ $day['date'] }}</th>
                                <td>{{ $day['taken'] }}</td>
                                <td>{{ $day['missed'] }}</td>
                                <td>{{ $day['percent'] === null ? '-' : $day['percent'].'%' }}</td>
                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </details>

        </section>


        {{-- =====================================================
             BY MEDICATION
        ====================================================== --}}

        <section class="profile-card">

            <div class="profile-card-heading">

                <div>

                    <h2>Per Obat</h2>

                    <p>Diurutkan dari kepatuhan terendah.</p>

                </div>

            </div>

            <ul class="adherence-medications">

                @foreach ($report['medications'] as $medication)

                    <li>

                        <span class="adherence-medication-name">{{ $medication['name'] }}</span>

                        <div class="adherence-medication-bar">
                            <div style="width: {{ $medication['percent'] }}%"></div>
                        </div>

                        <span class="adherence-medication-value">
                            <strong>{{ $medication['percent'] }}%</strong>
                            {{ $medication['taken'] }}/{{ $medication['total'] }} dosis
                        </span>

                    </li>

                @endforeach

            </ul>

        </section>

    @endif


    <div class="profile-back">

        <a href="{{ $backUrl }}">
            ← Kembali
        </a>

    </div>

</div>

@endsection

@push('scripts')
<script>
    (function () {
        const chart = document.getElementById('adherence-chart');

        if (!chart) {
            return;
        }

        const tooltip = document.getElementById('adherence-tooltip');
        const title = tooltip.querySelector('strong');
        const body = tooltip.querySelector('span');

        function show(column) {
            title.textContent = column.dataset.tipTitle;
            body.textContent = column.dataset.tipBody;
            tooltip.hidden = false;

            const chartBox = chart.getBoundingClientRect();
            const columnBox = column.getBoundingClientRect();
            const center = columnBox.left + columnBox.width / 2 - chartBox.left;
            const half = tooltip.offsetWidth / 2;
            const left = Math.min(Math.max(half, center), chartBox.width - half);

            tooltip.style.left = left + 'px';
        }

        function hide() {
            tooltip.hidden = true;
        }

        chart.querySelectorAll('.adherence-column').forEach((column) => {
            column.addEventListener('pointerenter', () => show(column));
            column.addEventListener('pointerleave', hide);
            column.addEventListener('focus', () => show(column));
            column.addEventListener('blur', hide);
        });
    })();
</script>
@endpush
