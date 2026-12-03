@extends('layouts.app')

@section('title', $symptom->exists ? 'Ubah Keluhan' : 'Tambah Keluhan')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $symptom->exists ? 'Ubah Keluhan' : 'Tambah Keluhan'])

    <section class="profile-card">

        <form
            method="POST"
            action="{{ $symptom->exists ? route('admin.symptoms.update', $symptom) : route('admin.symptoms.store') }}"
            class="profile-form"
        >

            @csrf

            @if ($symptom->exists)
                @method('PUT')
            @endif

            <div class="profile-field-row">

                <div class="profile-field">
                    <label for="name">Nama Keluhan</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $symptom->name) }}" maxlength="100" required>
                </div>

                <div class="profile-field">
                    <label for="level">Tingkat</label>
                    <select id="level" name="level" required>
                        @foreach (\App\Models\Symptom::LEVELS as $value => $label)
                            <option value="{{ $value }}" @selected(old('level', $symptom->level) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

            </div>

            <div class="profile-field">
                <label for="keywords">Kata Kunci</label>
                <input type="text" id="keywords" name="keywords" value="{{ old('keywords', $symptom->keywords) }}" maxlength="500" placeholder="Contoh: demam, panas, meriang" required>
                <small>Pisahkan dengan koma. Keluhan cocok jika mengandung salah satu kata kunci.</small>
            </div>

            <div class="profile-field">
                <label for="specialty">Spesialisasi yang Dirujuk</label>
                <input type="text" id="specialty" name="specialty" value="{{ old('specialty', $symptom->specialty) }}" maxlength="100" placeholder="Contoh: Dokter Umum">
                <small>Wajib untuk tingkat "Perlu ke dokter", dan harus sama dengan spesialisasi di data dokter.</small>
            </div>

            <div class="profile-field">
                <label for="advice">Informasi Umum</label>
                <textarea id="advice" name="advice" rows="3" maxlength="2000" required>{{ old('advice', $symptom->advice) }}</textarea>
            </div>

            <div class="profile-field">
                <label for="warning_signs">Tanda Bahaya</label>
                <textarea id="warning_signs" name="warning_signs" rows="2" maxlength="2000">{{ old('warning_signs', $symptom->warning_signs) }}</textarea>
            </div>

            <fieldset class="medication-time-fields">

                <legend>Obat Bebas yang Disarankan</legend>

                <small>Tidak boleh diisi untuk tingkat "Darurat". Obat bebas ditandai di menu Obat.</small>

                @forelse ($drugs as $drug)
                    <label class="checkbox-row">
                        <input
                            type="checkbox"
                            name="drugs[]"
                            value="{{ $drug->id }}"
                            @checked(in_array($drug->id, array_map('intval', (array) old('drugs', $selectedDrugs)), true))
                        >
                        <span>{{ $drug->label() }}</span>
                    </label>
                @empty
                    <small>Belum ada obat yang ditandai sebagai obat bebas.</small>
                @endforelse

            </fieldset>

            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">Simpan</button>

                <a href="{{ route('admin.symptoms.index') }}" class="btn btn-outline">Batal</a>

            </div>

        </form>

    </section>

</div>

@endsection
