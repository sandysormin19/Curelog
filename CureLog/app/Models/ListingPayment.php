<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingPayment extends Model
{
    protected $fillable = [
        'user_id',
        'amount',
        'period_end',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'period_end' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(HealthProvider::class, 'health_provider_id');
    }
}
