<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Drug extends Model
{
    protected $fillable = [
        'name',
        'dosage',
        'package',
        'is_otc',
        'min_age',
        'avoid_conditions',
        'usage_note',
    ];

    protected function casts(): array
    {
        return [
            'is_otc' => 'boolean',
            'min_age' => 'integer',
        ];
    }

    public function prices(): HasMany
    {
        return $this->hasMany(DrugPrice::class);
    }

    public function symptoms(): BelongsToMany
    {
        return $this->belongsToMany(Symptom::class);
    }

    public function label(): string
    {
        return $this->name.' '.$this->dosage;
    }
}
