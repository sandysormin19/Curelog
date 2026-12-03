<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Symptom extends Model
{
    public const EMERGENCY = 'emergency';
    public const SEE_DOCTOR = 'see_doctor';
    public const SELF_CARE = 'self_care';

    public const LEVELS = [
        self::SELF_CARE => 'Perawatan mandiri',
        self::SEE_DOCTOR => 'Perlu ke dokter',
        self::EMERGENCY => 'Darurat',
    ];

    protected $fillable = [
        'name',
        'keywords',
        'level',
        'specialty',
        'advice',
        'warning_signs',
    ];

    protected function casts(): array
    {
        return [
            'validated_at' => 'datetime',
        ];
    }

    public function drugs(): BelongsToMany
    {
        return $this->belongsToMany(Drug::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function scopeValidated(Builder $query): void
    {
        $query->whereNotNull('validated_at');
    }

    /**
     * Sengaja mencocokkan sebagian kata, supaya "demamnya" tetap terbaca sebagai
     * "demam". Lebih aman terlalu banyak cocok daripada melewatkan tanda bahaya.
     */
    public function matches(string $complaint): bool
    {
        $complaint = mb_strtolower($complaint);

        foreach (explode(',', $this->keywords) as $keyword) {
            $keyword = mb_strtolower(trim($keyword));

            if ($keyword !== '' && str_contains($complaint, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
