@extends('layouts.app')

@section('title', 'Buat Laporan')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            BANTUAN
        </span>

        <h1>
            Buat Laporan
        </h1>

    </div>


    {{-- Laporan tidak dipantau setiap saat, jadi tidak boleh menggantikan layanan darurat. --}}
    <div class="advice-emergency-note" role="note">
        Laporan tidak ditanggapi langsung. Untuk kondisi gawat darurat, segera ke IGD terdekat atau hubungi <strong>119</strong>.
    </div>


    @include('partials.flash')


    <section class="profile-card">

        <form method="POST" action="{{ route('tickets.store') }}" class="profile-form">

            @csrf

            <div class="profile-field">

                <label for="category">Jenis Laporan</label>

                <select id="category" name="category" required>
                    @foreach (\App\Models\Ticket::CATEGORIES as $value => $label)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                    @endforeach
                </select>

            </div>

            <div class="profile-field">

                <label for="subject">Judul</label>

                <input type="text" id="subject" name="subject" value="{{ old('subject') }}" maxlength="150" required>

            </div>

            <div class="profile-field">

                <label for="message">Isi Laporan</label>

                <textarea id="message" name="message" rows="5" minlength="10" maxlength="2000" required>{{ old('message') }}</textarea>

            </div>

            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">Kirim Laporan</button>

                <a href="{{ route('tickets.index') }}" class="btn btn-outline">Batal</a>

            </div>

        </form>

    </section>

</div>

@endsection
