@extends('layouts.app')

@section('title', $medication->exists ? 'Ubah Obat' : 'Tambah Obat')

@section('content')

<div class="container profile-container">

    <div class="profile-heading">

        <span class="eyebrow">
            JADWAL & STOK
        </span>

        <h1>
            {{ $medication->exists ? 'Ubah Obat' : 'Tambah Obat' }}
        </h1>

        <p>
            Jadwal ini menjadi dasar pengingat dan perhitungan sisa stok.
        </p>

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

        <form
            method="POST"
            action="{{ $medication->exists ? route('medications.update', $medication->id) : route('medications.store') }}"
            class="profile-form"
        >

            @csrf

            @if ($medication->exists)
                @method('PUT')
            @endif


            <div class="profile-field-row">

                <div class="profile-field">

                    <label for="name">Nama Obat</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $medication->name) }}"
                        maxlength="100"
                        placeholder="Contoh: Metformin"
                        required
                    >

                </div>


                <div class="profile-field">

                    <label for="dosage">Dosis</label>

                    <input
                        type="text"
                        id="dosage"
                        name="dosage"
                        value="{{ old('dosage', $medication->dosage) }}"
                        maxlength="50"
                        placeholder="Contoh: 500 mg"
                        required
                    >

                </div>

            </div>


            <div class="profile-field-row">

                <div class="profile-field">

                    <label for="units_per_dose">Jumlah Sekali Minum</label>

                    <input
                        type="number"
                        id="units_per_dose"
                        name="units_per_dose"
                        value="{{ old('units_per_dose', $medication->units_per_dose) }}"
                        min="0.25"
                        max="1000"
                        step="0.25"
                        required
                    >

                </div>


                <div class="profile-field">

                    <label for="stock_quantity">Jumlah Stok</label>

                    <input
                        type="number"
                        id="stock_quantity"
                        name="stock_quantity"
                        value="{{ old('stock_quantity', $medication->stock_quantity) }}"
                        min="0"
                        max="100000"
                        step="0.25"
                        placeholder="Contoh: 30"
                        required
                    >

                </div>


                <div class="profile-field">

                    <label for="stock_unit">Satuan</label>

                    <select id="stock_unit" name="stock_unit" required>
                        @foreach (\App\Models\Medication::STOCK_UNITS as $unit)
                            <option
                                value="{{ $unit }}"
                                @selected(old('stock_unit', $medication->stock_unit) === $unit)
                            >
                                {{ $unit }}
                            </option>
                        @endforeach
                    </select>

                </div>

            </div>


            <fieldset class="medication-time-fields">

                <legend>Jam Minum</legend>

                <small id="frequency-label"></small>

                <div id="time-list">

                    @foreach (old('times', $times) as $time)

                        <div class="medication-time-row">

                            <input
                                type="time"
                                name="times[]"
                                value="{{ $time }}"
                                aria-label="Jam minum"
                                required
                            >

                            <button type="button" class="btn btn-outline btn-small" data-remove-time>
                                Hapus
                            </button>

                        </div>

                    @endforeach

                </div>

                <button type="button" class="btn btn-outline btn-small" id="add-time">
                    + Tambah Jam
                </button>

            </fieldset>


            <div class="profile-field">

                <label for="notes">Catatan (opsional)</label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    maxlength="500"
                    placeholder="Contoh: diminum sesudah makan"
                >{{ old('notes', $medication->notes) }}</textarea>

            </div>


            <div class="profile-form-actions medication-form-actions">

                <button type="submit" class="btn btn-primary">
                    {{ $medication->exists ? 'Simpan Perubahan' : 'Simpan Obat' }}
                </button>

                <a href="{{ route('medications.index') }}" class="btn btn-outline">
                    Batal
                </a>

            </div>

        </form>

    </section>

</div>

@endsection

@push('scripts')
<script>
    const MAX_TIMES = 8;
    const timeList = document.getElementById('time-list');
    const addTime = document.getElementById('add-time');
    const frequencyLabel = document.getElementById('frequency-label');

    function refreshTimes() {
        const rows = timeList.querySelectorAll('.medication-time-row');

        frequencyLabel.textContent = 'Frekuensi: ' + rows.length + 'x sehari';
        addTime.hidden = rows.length >= MAX_TIMES;
        rows.forEach((row) => {
            row.querySelector('[data-remove-time]').hidden = rows.length === 1;
        });
    }

    addTime.addEventListener('click', () => {
        const row = timeList.querySelector('.medication-time-row').cloneNode(true);

        row.querySelector('input').value = '';
        timeList.appendChild(row);
        row.querySelector('input').focus();
        refreshTimes();
    });

    timeList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-time]');

        if (button) {
            button.closest('.medication-time-row').remove();
            refreshTimes();
        }
    });

    refreshTimes();
</script>
@endpush
