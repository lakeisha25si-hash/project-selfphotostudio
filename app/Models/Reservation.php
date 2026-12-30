<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use App\Enums\ServiceType;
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

    public function resultFiles(): HasMany
    {
        return $this->hasMany(ReservationResultFile::class);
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

    /**
     * Tentukan apakah reservasi ini merupakan layanan sesi di Studio.
     */
    public function isStudio(): bool
    {
        return $this->package?->service?->type === ServiceType::Studio;
    }

    /**
     * Tentukan apakah reservasi ini merupakan layanan On-Demand ke lokasi pelanggan.
     */
    public function isOnDemand(): bool
    {
        return $this->package?->service?->type === ServiceType::OnDemand;
    }

    /**
     * Buat tautan WhatsApp ke admin untuk koordinasi & berbagi live location layanan On-Demand.
     */
    public function whatsappAdminUrl(): string
    {
        $adminWa = $this->normalizeWhatsappNumber(Setting::whatsappNumber()) ?? '6281234567890';
        $date = $this->schedule?->date?->copy()->locale('id')->translatedFormat('d F Y') ?? '-';
        $time = $this->schedule?->time_range ?? '-';

        $message = "Halo Admin, saya {$this->displayCustomerName()} dengan kode booking {$this->code} "
            ."(jadwal {$date}, {$time}). Saya ingin berkoordinasi dan mengirimkan live location "
            .'untuk pemasangan perlengkapan self-photo On-Demand (bukan fotografer). Terima kasih!';

        return 'https://wa.me/'.$adminWa.'?text='.rawurlencode($message);
    }

    /**
     * Buat tautan WhatsApp ke pelanggan untuk mengirimkan informasi & tautan hasil foto On-Demand.
     */
    public function whatsappCustomerResultsUrl(): ?string
    {
        $customerWa = $this->normalizeWhatsappNumber($this->displayCustomerPhone());

        if ($customerWa === null) {
            return null;
        }

        $brand = Setting::brandName();
        $trackingUrl = $this->tracking_token ? route('reservations.track.show', $this->tracking_token) : '';

        $message = "Halo {$this->displayCustomerName()}, terima kasih telah menggunakan layanan On-Demand {$brand} "
            ."(kode booking {$this->code}). Hasil foto sesi Anda sudah siap!";

        if ($trackingUrl !== '') {
            $message .= ' Anda juga dapat mengakses tautan aman hasil foto melalui halaman detail reservasi: '.$trackingUrl;
        }

        return 'https://wa.me/'.$customerWa.'?text='.rawurlencode($message);
    }

    /**
     * Normalisasi nomor WhatsApp ke format digit internasional (awalan 0 diubah ke 62, minimal 8 digit).
     */
    private function normalizeWhatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';

        if (strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
