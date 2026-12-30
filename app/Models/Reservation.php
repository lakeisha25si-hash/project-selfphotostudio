<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'tracking_token',
    'user_id',
    'customer_name',
    'customer_email',
    'customer_phone',
    'package_id',
    'schedule_id',
    'total_price',
    'status',
    'customer_note',
])]
class Reservation extends Model
{
    /**
     * Konversi tipe atribut.
     * Kolom active_schedule_id dihitung database dan sengaja tidak fillable.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_price' => 'integer',
            'status' => ReservationStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function location(): HasOne
    {
        return $this->hasOne(ReservationLocation::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function testimonial(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    /**
     * Reservasi yang masih menahan slot (belum dibatalkan).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ReservationStatus::activeValues());
    }

    /**
     * Nama pelanggan yang ditampilkan (pengguna terdaftar atau tamu).
     */
    public function displayCustomerName(): string
    {
        return $this->user?->name ?? $this->customer_name ?? 'Pelanggan';
    }

    /**
     * Email pelanggan yang ditampilkan (pengguna terdaftar atau tamu).
     */
    public function displayCustomerEmail(): ?string
    {
        return $this->user?->email ?? $this->customer_email;
    }

    /**
     * Nomor telepon pelanggan yang ditampilkan (pengguna terdaftar atau tamu).
     */
    public function displayCustomerPhone(): ?string
    {
        return $this->user?->phone ?? $this->customer_phone;
    }

    /**
     * Tentukan apakah reservasi dibuat tanpa akun pengguna (tamu).
     */
    public function isGuestBooking(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Pastikan reservasi memiliki token pelacakan unik dan simpan ke basis data bila belum ada.
     */
    public function ensureTrackingToken(): string
    {
        if (filled($this->tracking_token)) {
            return $this->tracking_token;
        }

        $token = Str::random(40);

        while (static::query()->where('tracking_token', $token)->exists()) {
            $token = Str::random(40);
        }

        $this->update(['tracking_token' => $token]);

        return $token;
    }
}
