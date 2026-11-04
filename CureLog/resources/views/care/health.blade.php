@extends('layouts.app')

@section('title', 'Profil Kesehatan '.$patient->name)

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            KELUARGA
        </span>

        <h1>
            Profil Kesehatan {{ $patient->name }}
        </h1>

        @if ($health)
            <p>Usia saat ini: <strong>{{ $health->age() }} tahun</strong>.</p>
        @endif

    </div>


    @if ($errors->any())

        <div class="profile-error">

            <strong>Terjadi kesalahan</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif


    <section class="profile-card">

        @include('partials.health-form', [
            'health' => $health,
            'action' => route('care.health.update', $patient->id),
        ])

    </section>


    <div class="profile-back">

        <a href="{{ route('care.index') }}">
            ← Kembali ke Keluarga
        </a>

    </div>

</div>

@endsection
