@extends('layouts.app')

@section('title', 'Admin Pengaduan')

@section('content')

<div class="container medication-container">

    @include('admin._nav', ['heading' => 'Pengaduan & Saran'])

    <div class="admin-toolbar">

        @if ($openOnly)
            <a href="{{ route('admin.tickets.index') }}" class="btn btn-outline btn-small">Tampilkan semua</a>
        @else
            <a href="{{ route('admin.tickets.index', ['status' => \App\Models\Ticket::OPEN]) }}" class="btn btn-outline btn-small">
                Menunggu tanggapan ({{ $openCount }})
            </a>
        @endif

    </div>

    <section class="profile-card">

        @if ($tickets->isEmpty())

            <p class="dose-empty">Belum ada laporan.</p>

        @else

            <div class="admin-table-wrap">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th scope="col">Laporan</th>
                            <th scope="col">Pengirim</th>
                            <th scope="col">Dikirim</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($tickets as $ticket)

                            <tr>

                                <th scope="row">
                                    <a href="{{ route('admin.tickets.show', $ticket) }}">{{ $ticket->subject }}</a>
                                    <small>{{ $ticket->categoryLabel() }}</small>
                                </th>

                                <td>{{ $ticket->user->name }}</td>

                                <td>{{ $ticket->created_at->format('d/m/Y H:i') }}</td>

                                <td>
                                    <span @class(['medication-badge', 'low' => $ticket->status === \App\Models\Ticket::OPEN])>
                                        {{ $ticket->statusLabel() }}
                                    </span>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            @include('partials.pager', ['paginator' => $tickets])

        @endif

    </section>

</div>

@endsection
