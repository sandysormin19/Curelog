<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    public const OPEN = 'open';
    public const ANSWERED = 'answered';
    public const CLOSED = 'closed';

    public const CATEGORIES = [
        'complaint' => 'Pengaduan',
        'data_error' => 'Data obat, harga, atau dokter salah',
        'suggestion' => 'Saran',
    ];

    public const STATUSES = [
        self::OPEN => 'Menunggu tanggapan',
        self::ANSWERED => 'Sudah ditanggapi',
        self::CLOSED => 'Selesai',
    ];

    protected $fillable = [
        'category',
        'subject',
        'message',
    ];

    protected function casts(): array
    {
        return [
            'replied_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
