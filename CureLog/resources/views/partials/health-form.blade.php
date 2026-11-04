<form
    method="POST"
    action="{{ $action }}"
    class="profile-form"
>

    @csrf

    @method('PUT')


    <div class="profile-field-row">

        <div class="profile-field">

            <label for="birth_date">
                Tanggal Lahir
            </label>

            <input
                type="date"
                id="birth_date"
                name="birth_date"
                value="{{ old('birth_date', $health?->birth_date?->format('Y-m-d')) }}"
                max="{{ now()->subDay()->format('Y-m-d') }}"
                required
            >

        </div>


        <div class="profile-field">

            <label for="gender">
                Jenis Kelamin
            </label>

            <select
                id="gender"
                name="gender"
                required
            >
                <option value="">Pilih jenis kelamin</option>

                @foreach (\App\Models\HealthProfile::GENDERS as $value => $label)

                    <option
                        value="{{ $value }}"
                        @selected(old('gender', $health?->gender) === $value)
                    >
                        {{ $label }}
                    </option>

                @endforeach
            </select>

        </div>

    </div>


    <div class="profile-field-row">

        <div class="profile-field">

            <label for="height_cm">
                Tinggi Badan (cm)
            </label>

            <input
                type="number"
                id="height_cm"
                name="height_cm"
                value="{{ old('height_cm', $health?->height_cm) }}"
                min="30"
                max="250"
                step="0.1"
                placeholder="Contoh: 165"
            >

        </div>


        <div class="profile-field">

            <label for="weight_kg">
                Berat Badan (kg)
            </label>

            <input
                type="number"
                id="weight_kg"
                name="weight_kg"
                value="{{ old('weight_kg', $health?->weight_kg) }}"
                min="2"
                max="400"
                step="0.1"
                placeholder="Contoh: 60"
            >

        </div>

    </div>


    <div class="profile-field">

        <label for="conditions">
            Kondisi Kesehatan
        </label>

        <textarea
            id="conditions"
            name="conditions"
            rows="3"
            maxlength="1000"
            placeholder="Contoh: hipertensi, diabetes tipe 2"
        >{{ old('conditions', $health?->conditions) }}</textarea>

    </div>


    <div class="profile-field">

        <label for="allergies">
            Alergi Obat
        </label>

        <input
            type="text"
            id="allergies"
            name="allergies"
            value="{{ old('allergies', $health?->allergies) }}"
            maxlength="500"
            placeholder="Contoh: paracetamol, antasida"
        >

        <small>Pisahkan dengan koma, dan tulis nama obatnya.</small>

    </div>


    <label class="checkbox-row">
        <input type="checkbox" name="is_pregnant" value="1" @checked(old('is_pregnant', $health?->is_pregnant))>
        <span>Sedang hamil</span>
    </label>

    <label class="checkbox-row">
        <input type="checkbox" name="is_breastfeeding" value="1" @checked(old('is_breastfeeding', $health?->is_breastfeeding))>
        <span>Sedang menyusui</span>
    </label>


    <div class="profile-form-actions">

        <button
            type="submit"
            class="btn btn-primary"
        >
            Simpan Profil Kesehatan
        </button>

    </div>

</form>
