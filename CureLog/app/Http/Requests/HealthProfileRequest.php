<?php

namespace App\Http\Requests;

use App\Models\HealthProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HealthProfileRequest extends FormRequest
{
    /**
     * Checkbox yang tidak dicentang tidak terkirim, jadi nilainya dibuat eksplisit.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_pregnant' => $this->boolean('is_pregnant'),
            'is_breastfeeding' => $this->boolean('is_breastfeeding'),
        ]);
    }

    public function rules(): array
    {
        return [
            'is_pregnant' => ['boolean'],
            'is_breastfeeding' => ['boolean'],
            'allergies' => ['nullable', 'string', 'max:500'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'gender' => ['required', Rule::in(array_keys(HealthProfile::GENDERS))],
            'height_cm' => ['nullable', 'numeric', 'between:30,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:2,400'],
            'conditions' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.date' => 'Tanggal lahir tidak valid.',
            'birth_date.before' => 'Tanggal lahir harus sebelum hari ini.',
            'birth_date.after' => 'Tanggal lahir tidak valid.',
            'gender.required' => 'Jenis kelamin wajib dipilih.',
            'gender.in' => 'Jenis kelamin tidak valid.',
            'height_cm.numeric' => 'Tinggi badan harus berupa angka.',
            'height_cm.between' => 'Tinggi badan harus antara 30 dan 250 cm.',
            'weight_kg.numeric' => 'Berat badan harus berupa angka.',
            'weight_kg.between' => 'Berat badan harus antara 2 dan 400 kg.',
            'conditions.max' => 'Kondisi kesehatan maksimal 1000 karakter.',
            'allergies.max' => 'Alergi maksimal 500 karakter.',
        ];
    }
}
