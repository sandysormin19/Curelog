<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Medication extends Model
{
    public const LOW_STOCK_DAYS = 7;

    public const STOCK_UNITS = [
        'tablet',
        'kapsul',
        'sachet',
        'ml',
        'tetes',
        'semprot',
    ];

    protected $fillable = [
        'name',
        'dosage',
        'units_per_dose',
        'stock_quantity',
        'stock_unit',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'units_per_dose' => 'float',
            'stock_quantity' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(MedicationSchedule::class)->orderBy('time');
    }

    public function doseLogs(): HasMany
    {
        return $this->hasMany(DoseLog::class);
    }

    /**
     * Jumlah yang dipakai per hari: dosis sekali minum x frekuensi harian.
     */
    public function dailyUsage(): float
    {
        return $this->units_per_dose * $this->schedules->count();
    }

    /**
     * Sisa hari sebelum stok habis, atau null jika belum ada jadwal.
     */
    public function daysLeft(): ?int
    {
        $dailyUsage = $this->dailyUsage();

        if ($dailyUsage <= 0) {
            return null;
        }

        return (int) floor($this->stock_quantity / $dailyUsage);
    }

    public function isLowStock(): bool
    {
        $daysLeft = $this->daysLeft();

        return $daysLeft !== null && $daysLeft <= self::LOW_STOCK_DAYS;
    }

    public function stockLabel(): string
    {
        return self::formatQuantity($this->stock_quantity).' '.$this->stock_unit;
    }

    public function doseLabel(): string
    {
        return self::formatQuantity($this->units_per_dose).' '.$this->stock_unit;
    }

    /**
     * Menampilkan 2.50 sebagai "2,5" dan 30.00 sebagai "30".
     */
    private static function formatQuantity(float $value): string
    {
        $formatted = number_format($value, 2, ',', '.');

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
