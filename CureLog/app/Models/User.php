<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\CareReminder;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'premium_until' => 'datetime',
            'email_dose_reminders' => 'boolean',
            'email_missed_alerts' => 'boolean',
            'email_stock_alerts' => 'boolean',
            'senior_mode' => 'boolean',
        ];
    }

    public function partnerPharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class, 'partner_pharmacy_id');
    }

    public function partnerProvider(): BelongsTo
    {
        return $this->belongsTo(HealthProvider::class, 'partner_provider_id');
    }

    public function isPartner(): bool
    {
        return $this->partner_pharmacy_id !== null || $this->partner_provider_id !== null;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Kode dibuat saat pertama kali dibutuhkan, karena tidak semua pengguna memakainya.
     */
    public function referralCode(): string
    {
        if (! $this->referral_code) {
            do {
                $code = strtoupper(Str::random(8));
            } while (self::where('referral_code', $code)->exists());

            $this->forceFill(['referral_code' => $code])->save();
        }

        return $this->referral_code;
    }

    /**
     * Pengaturan hanya berlaku untuk email; notifikasi di web selalu tersimpan.
     */
    public function wantsEmail(string $category): bool
    {
        return match ($category) {
            CareReminder::DOSE => $this->email_dose_reminders ?? true,
            CareReminder::MISSED => $this->email_missed_alerts ?? true,
            CareReminder::STOCK => $this->email_stock_alerts ?? true,
            default => true,
        };
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPremium(): bool
    {
        return $this->premium_until !== null && $this->premium_until->isFuture();
    }

    /**
     * Akun mendapat manfaat premium dari paketnya sendiri atau dari keluarga yang
     * terhubung, karena biasanya anak yang berlangganan untuk orang tuanya.
     */
    public function hasPremiumAccess(): bool
    {
        return $this->isPremium()
            || $this->caregivers()->where('premium_until', '>', now())->exists();
    }

    public function healthProfile(): HasOne
    {
        return $this->hasOne(HealthProfile::class);
    }

    public function medications(): HasMany
    {
        return $this->hasMany(Medication::class);
    }

    /**
     * Orang tua yang dipantau oleh akun ini.
     */
    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'care_links', 'caregiver_id', 'patient_id')->withTimestamps();
    }

    /**
     * Keluarga yang boleh memantau akun ini.
     */
    public function caregivers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'care_links', 'patient_id', 'caregiver_id')->withTimestamps();
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function careInvite(): HasOne
    {
        return $this->hasOne(CareInvite::class, 'patient_id');
    }
}
