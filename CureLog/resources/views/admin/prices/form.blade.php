@extends('layouts.app')

@section('title', $price->exists ? 'Ubah Harga' : 'Tambah Harga')

@section('content')

<div class="container profile-container">

    @include('admin._nav', ['heading' => $price->exists ? 'Ubah Harga' : 'Tambah Harga'])

    <section class="profile-card">

        @if ($drugs->isEmpty() || $pharmacies->isEmpty())

            <p class="dose-empty">
                Tambahkan minimal satu obat dan satu apotek sebelum mengisi harga.
            </p>

        @else

            <form
                method="POST"
                action="{{ $price->exists ? route('admin.prices.update', $price) : route('admin.prices.store') }}"
                class="profile-form"
            >

                @csrf

                @if ($price->exists)
                    @method('PUT')
                @endif

                <div class="profile-field">

                    <label for="drug_id">Obat</label>

                    <select id="drug_id" name="drug_id" required>

                        <option value="">Pilih obat</option>

                        @foreach ($drugs as $drug)
                            <option value="{{ $drug->id }}" @selected((int) old('drug_id', $price->drug_id) === $drug->id)>
                                {{ $drug->label() }} ({{ $drug->package }})
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="profile-field">

                    <label for="pharmacy_id">Apotek</label>

                    <select id="pharmacy_id" name="pharmacy_id" required>

                        <option value="">Pilih apotek</option>

                        @foreach ($pharmacies as $pharmacy)
                            <option value="{{ $pharmacy->id }}" @selected((int) old('pharmacy_id', $price->pharmacy_id) === $pharmacy->id)>
                                {{ $pharmacy->name }} ({{ $pharmacy->city }})
                            </option>
                        @endforeach

                    </select>

                </div>

                <div class="profile-field">

                    <label for="price">Harga per Kemasan (Rp)</label>

                    <input
                        type="number"
                        id="price"
                        name="price"
                        value="{{ old('price', $price->price) }}"
                        min="1"
                        max="100000000"
                        step="1"
                        placeholder="Contoh: 8500"
                        required
                    >

                    <small>
                        Harga baru atau yang diubah harus divalidasi lagi sebelum tampil ke pengguna.
                    </small>

                </div>

                <div class="profile-form-actions medication-form-actions">

                    <button type="submit" class="btn btn-primary">Simpan</button>

                    <a href="{{ route('admin.prices.index') }}" class="btn btn-outline">Batal</a>

                </div>

            </form>

        @endif

    </section>

</div>

@endsection
