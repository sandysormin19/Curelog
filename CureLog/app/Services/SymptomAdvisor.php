<?php

namespace App\Services;

use App\Models\Drug;
use App\Models\Symptom;
use App\Models\User;

class SymptomAdvisor
{
    /**
     * Mencocokkan keluhan dengan data yang sudah divalidasi. Tanda bahaya
     * mengalahkan semuanya: saat ada yang cocok, tidak ada saran obat sama sekali.
     */
    public function advise(string $complaint, User $subject): array
    {
        $matched = Symptom::query()
            ->validated()
            ->with(['drugs' => fn ($query) => $query
                ->where('is_otc', true)
                ->withMin(['prices as lowest_price' => fn ($prices) => $prices->validated()], 'price')
                ->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn (Symptom $symptom) => $symptom->matches($complaint))
            ->groupBy('level');

        $emergency = $matched->get(Symptom::EMERGENCY, collect());
        $profile = $subject->healthProfile;

        return [
            'found' => $matched->isNotEmpty(),
            'emergency' => $emergency,
            'seeDoctor' => $emergency->isEmpty() ? $matched->get(Symptom::SEE_DOCTOR, collect()) : collect(),
            'selfCare' => $emergency->isEmpty()
                ? $matched->get(Symptom::SELF_CARE, collect())->map(fn (Symptom $symptom) => $this->selfCare($symptom, $subject))
                : collect(),
            'hasProfile' => $profile !== null,
        ];
    }

    private function selfCare(Symptom $symptom, User $subject): array
    {
        $suitable = [];
        $excluded = [];

        foreach ($symptom->drugs as $drug) {
            $reason = $this->exclusionReason($drug, $subject);

            if ($reason) {
                $excluded[] = ['drug' => $drug, 'reason' => $reason];
            } else {
                $suitable[] = $drug;
            }
        }

        return [
            'symptom' => $symptom,
            'suitable' => $suitable,
            'excluded' => $excluded,
        ];
    }

    /**
     * Obat tidak disarankan otomatis jika tidak cocok dengan profil pengguna.
     */
    private function exclusionReason(Drug $drug, User $subject): ?string
    {
        $profile = $subject->healthProfile;

        if (! $profile) {
            return null;
        }

        // Obat bebas sekalipun perlu dikonsultasikan saat hamil atau menyusui.
        if ($profile->is_pregnant) {
            return 'Profil kesehatan mencantumkan sedang hamil.';
        }

        if ($profile->is_breastfeeding) {
            return 'Profil kesehatan mencantumkan sedang menyusui.';
        }

        $drugName = mb_strtolower($drug->name);

        foreach (explode(',', (string) $profile->allergies) as $allergy) {
            $allergy = mb_strtolower(trim($allergy));

            if ($allergy !== '' && (str_contains($drugName, $allergy) || str_contains($allergy, $drugName))) {
                return 'Profil kesehatan mencantumkan alergi '.$allergy.'.';
            }
        }

        if ($drug->min_age !== null && $profile->age() < $drug->min_age) {
            return 'Usia di bawah '.$drug->min_age.' tahun.';
        }

        $conditions = mb_strtolower((string) $profile->conditions);

        foreach (explode(',', (string) $drug->avoid_conditions) as $condition) {
            $condition = mb_strtolower(trim($condition));

            if ($condition !== '' && str_contains($conditions, $condition)) {
                return 'Profil kesehatan mencantumkan '.$condition.'.';
            }
        }

        return null;
    }
}
