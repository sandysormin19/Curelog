@extends('layouts.app')

@section('title', $drug->exists ? 'Ubah Obat' : 'Tambah Obat')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $drug->exists ? 'Ubah Obat' : 'Tambah Obat'])

    <section class="profile-card">

        <form
            method="POST"
            action="{{ $drug->exists ? route('admin.drugs.update', $drug) : route('admin.drugs.store') }}"
            class="profile-form"
        >

            @csrf

            @if ($drug->exists)
                @method('PUT')
            @endif

            <div class="profile-field">
                <label for="name">Nama Obat</label>
                <input type="text" id="name" name="name" value="{{ old('name', $drug->name) }}" maxlength="100" placeholder="Contoh: Metformin" required>
            </div>

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="dosage">Dosis</label>
                    <input type="text" id="dosage" name="dosage" value="{{ old('dosage', $drug->dosage) }}" maxlength="50" placeholder="Contoh: 500 mg" required>
                </div>

                <div class="profile-field">
                    <label for="package">Kemasan</label>
                    <input type="text" id="package" name="package" value="{{ old('package', $drug->package) }}" maxlength="100" placeholder="Contoh: Strip isi 10 tablet" required>
                </div>

            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_otc" value="1" @checked(old('is_otc', $drug->is_otc))>
                <span>Obat bebas (boleh muncul pada saran keluhan)</span>
            </label>

            <div class="profile-field">
                <label for="min_age">Usia Minimal (opsional)</label>
                <input type="number" id="min_age" name="min_age" value="{{ old('min_age', $drug->min_age) }}" min="0" max="120">
            </div>

            <div class="profile-field">
                <label for="avoid_conditions">Kondisi yang Dihindari (opsional)</label>
                <input type="text" id="avoid_conditions" name="avoid_conditions" value="{{ old('avoid_conditions', $drug->avoid_conditions) }}" maxlength="500" placeholder="Contoh: gangguan hati, hepatitis">
                <small>Pisahkan dengan koma. Dicocokkan dengan kondisi di profil kesehatan pengguna.</small>
            </div>

            <div class="profile-field">
                <label for="usage_note">Catatan Penggunaan (opsional)</label>
                <input type="text" id="usage_note" name="usage_note" value="{{ old('usage_note', $drug->usage_note) }}" maxlength="500">
            </div>

            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">Simpan</button>

                <a href="{{ route('admin.drugs.index') }}" class="btn btn-outline">Batal</a>

            </div>

        </form>

    </section>

</div>

@endsection
