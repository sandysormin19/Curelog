<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pharmacy extends Model
{
    protected $fillable = [
        'name',
        'address',
        'city',
        'phone',
        'latitude',
        'longitude',
    ];

    public function prices(): HasMany
    {
        return $this->hasMany(DrugPrice::class);
    }

    public function mapUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='
            .urlencode($this->name.', '.$this->address.', '.$this->city);
    }
}
