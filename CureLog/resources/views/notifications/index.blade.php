@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            PENGINGAT
        </span>

        <h1>
            Notifikasi
        </h1>

    </div>


    @if ($notifications->isEmpty())

        <section class="profile-card medication-empty">

            <h2>Belum ada notifikasi</h2>

            <p>
                Pengingat minum obat, dosis terlewat, dan stok hampir habis akan muncul di sini.
            </p>

        </section>

    @else

        <section class="profile-card">

            <ul class="notification-list">

                @foreach ($notifications as $notification)

                    <li @class(['notification-unread' => ! $notification->read_at])>

                        <a href="{{ $notification->data['path'] }}">

                            <strong>{{ $notification->data['title'] }}</strong>

                            <span>{{ $notification->data['body'] }}</span>

                            <time>{{ $notification->created_at->format('d/m/Y H:i') }}</time>

                        </a>

                    </li>

                @endforeach

            </ul>

        </section>

    @endif

</div>

@endsection
