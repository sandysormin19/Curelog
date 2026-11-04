@extends('layouts.app')

@section('title', $provider->exists ? 'Ubah Data' : 'Tambah Data')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $provider->exists ? 'Ubah Dokter & RS' : 'Tambah Dokter & RS'])

    <section class="profile-card">

        <form
            method="POST"
            action="{{ $provider->exists ? route('admin.providers.update', $provider) : route('admin.providers.store') }}"
            class="profile-form"
        >

            @csrf

            @if ($provider->exists)
                @method('PUT')
            @endif

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="name">Nama</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $provider->name) }}" maxlength="150" required>
                </div>

                <div class="profile-field">
                    <label for="type">Jenis</label>
                    <select id="type" name="type" required>
                        @foreach (\App\Models\HealthProvider::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $provider->type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="profile-field">
                <label for="specialty">Spesialisasi</label>
                <input type="text" id="specialty" name="specialty" value="{{ old('specialty', $provider->specialty) }}" maxlength="100" placeholder="Contoh: Dokter Umum" required>
            </div>

            <div class="profile-field">
                <label for="address">Alamat</label>
                <input type="text" id="address" name="address" value="{{ old('address', $provider->address) }}" maxlength="255" required>
            </div>

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="city">Kota</label>
                    <input type="text" id="city" name="city" value="{{ old('city', $provider->city) }}" maxlength="100" required>
                </div>

                <div class="profile-field">
                    <label for="phone">Telepon (opsional)</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $provider->phone) }}" maxlength="30">
                </div>

            </div>

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="latitude">Latitude (opsional)</label>
                    <input type="number" id="latitude" name="latitude" value="{{ old('latitude', $provider->latitude) }}" min="-90" max="90" step="any">
                </div>

                <div class="profile-field">
                    <label for="longitude">Longitude (opsional)</label>
                    <input type="number" id="longitude" name="longitude" value="{{ old('longitude', $provider->longitude) }}" min="-180" max="180" step="any">
                </div>

            </div>

            <div class="profile-field">
                <label for="partner_email">Email Akun Mitra (opsional)</label>
                <input type="email" id="partner_email" name="partner_email" value="{{ old('partner_email', $provider->exists ? \App\Models\User::where('partner_provider_id', $provider->id)->value('email') : '') }}">
                <small>Akun harus sudah terdaftar. Kosongkan untuk melepas akun mitra.</small>
            </div>

            <label class="checkbox-row">
                <input type="checkbox" name="is_sponsored" value="1" @checked(old('is_sponsored', $provider->is_sponsored))>
                <span>Listing berbayar (tampil lebih dulu dengan label "Sponsor")</span>
            </label>

            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">Simpan</button>

                <a href="{{ route('admin.providers.index') }}" class="btn btn-outline">Batal</a>

            </div>

        </form>

    </section>

</div>

@endsection
