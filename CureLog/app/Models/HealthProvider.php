<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HealthProvider extends Model
{
    public const TYPES = [
        'doctor' => 'Dokter',
        'clinic' => 'Klinik',
        'hospital' => 'Rumah Sakit',
    ];

    protected $fillable = [
        'name',
        'type',
        'specialty',
        'address',
        'city',
        'phone',
        'is_sponsored',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'is_sponsored' => 'boolean',
            'validated_at' => 'datetime',
            'sponsored_until' => 'datetime',
        ];
    }

    public function isSponsoredNow(): bool
    {
        return $this->is_sponsored || ($this->sponsored_until !== null && $this->sponsored_until->isFuture());
    }

    public function listingPayments(): HasMany
    {
        return $this->hasMany(ListingPayment::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function scopeValidated(Builder $query): void
    {
        $query->whereNotNull('validated_at');
    }
}
