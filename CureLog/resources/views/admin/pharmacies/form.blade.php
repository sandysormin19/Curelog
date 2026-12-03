@extends('layouts.app')

@section('title', $pharmacy->exists ? 'Ubah Apotek' : 'Tambah Apotek')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $pharmacy->exists ? 'Ubah Apotek' : 'Tambah Apotek'])

    <section class="profile-card">

        <form
            method="POST"
            action="{{ $pharmacy->exists ? route('admin.pharmacies.update', $pharmacy) : route('admin.pharmacies.store') }}"
            class="profile-form"
        >

            @csrf

            @if ($pharmacy->exists)
                @method('PUT')
            @endif

            <div class="profile-field">
                <label for="name">Nama Apotek</label>
                <input type="text" id="name" name="name" value="{{ old('name', $pharmacy->name) }}" maxlength="100" required>
            </div>

            <div class="profile-field">
                <label for="address">Alamat</label>
                <input type="text" id="address" name="address" value="{{ old('address', $pharmacy->address) }}" maxlength="255" required>
            </div>

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="city">Kota</label>
                    <input type="text" id="city" name="city" value="{{ old('city', $pharmacy->city) }}" maxlength="100" required>
                </div>

                <div class="profile-field">
                    <label for="phone">Telepon (opsional)</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $pharmacy->phone) }}" maxlength="30">
                </div>

            </div>

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="latitude">Latitude (opsional)</label>
                    <input type="number" id="latitude" name="latitude" value="{{ old('latitude', $pharmacy->latitude) }}" min="-90" max="90" step="any">
                </div>

                <div class="profile-field">
                    <label for="longitude">Longitude (opsional)</label>
                    <input type="number" id="longitude" name="longitude" value="{{ old('longitude', $pharmacy->longitude) }}" min="-180" max="180" step="any">
                </div>

            </div>

            <div class="profile-field">
                <label for="partner_email">Email Akun Mitra (opsional)</label>
                <input type="email" id="partner_email" name="partner_email" value="{{ old('partner_email', $pharmacy->exists ? \App\Models\User::where('partner_pharmacy_id', $pharmacy->id)->value('email') : '') }}">
                <small>Akun harus sudah terdaftar. Kosongkan untuk melepas akun mitra.</small>
            </div>

            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">Simpan</button>

                <a href="{{ route('admin.pharmacies.index') }}" class="btn btn-outline">Batal</a>

            </div>

        </form>

    </section>

</div>

@endsection
