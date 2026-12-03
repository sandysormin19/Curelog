<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoseLog extends Model
{
    public const TAKEN = 'taken';
    public const SNOOZED = 'snoozed';
    public const MISSED = 'missed';

    protected $fillable = [
        'scheduled_at',
        'status',
        'snoozed_until',
        'taken_at',
        'confirmed_by',
        'units_deducted',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'snoozed_until' => 'datetime',
            'taken_at' => 'datetime',
            'units_deducted' => 'float',
        ];
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
