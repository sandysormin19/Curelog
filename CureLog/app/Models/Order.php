<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    public const PLACED = 'placed';
    public const COMPLETED = 'completed';
    public const CANCELLED = 'cancelled';

    public const STATUSES = [
        self::PLACED => 'Menunggu diambil',
        self::COMPLETED => 'Selesai',
        self::CANCELLED => 'Dibatalkan',
    ];

    protected $fillable = [
        'patient_id',
        'pharmacy_id',
        'drug_price_id',
        'drug_name',
        'pharmacy_name',
        'requires_prescription',
        'quantity',
        'unit_price',
        'total',
        'commission',
    ];

    protected function casts(): array
    {
        return [
            'requires_prescription' => 'boolean',
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'total' => 'integer',
            'commission' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
