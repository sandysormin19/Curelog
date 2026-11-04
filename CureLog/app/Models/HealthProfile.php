<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthProfile extends Model
{
    public const GENDERS = [
        'male' => 'Laki-laki',
        'female' => 'Perempuan',
    ];

    protected $fillable = [
        'birth_date',
        'gender',
        'height_cm',
        'weight_kg',
        'conditions',
        'is_pregnant',
        'is_breastfeeding',
        'allergies',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'height_cm' => 'float',
            'weight_kg' => 'float',
            'is_pregnant' => 'boolean',
            'is_breastfeeding' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function age(): int
    {
        return (int) $this->birth_date->diffInYears(now());
    }
}
