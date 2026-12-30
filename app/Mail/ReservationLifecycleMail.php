<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReservationLifecycleMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Reservation $reservation,
        public string $event,
        public ?string $reason = null,
    ) {
        //
    }

    public function envelope(): Envelope
    {
        $brand = Setting::brandName();
        $code = $this->reservation->code;

        $subject = match ($this->event) {
            'created' => "[{$brand}] Reservasi Diterima — {$code}",
            'payment_confirmed' => "[{$brand}] Pembayaran Dikonfirmasi — {$code}",
            'confirmed' => "[{$brand}] Reservasi Dikonfirmasi — {$code}",
            'studio_reminder' => "[{$brand}] Pengingat Jadwal Sesi Studio — {$code}",
            'completed' => "[{$brand}] Sesi Foto Selesai — {$code}",
            'results_ready' => "[{$brand}] Hasil Foto Siap Diunduh — {$code}",
            'cancelled' => "[{$brand}] Reservasi Dibatalkan — {$code}",
            'payment_rejected' => "[{$brand}] Pembayaran Ditolak / Perlu Diperiksa — {$code}",
            default => "[{$brand}] Pembaruan Reservasi — {$code}",
        };

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $this->reservation->loadMissing(['user', 'package.service', 'schedule', 'location', 'resultFiles']);

        [$headline, $intro] = match ($this->event) {
            'created' => [
                'Reservasi Anda Berhasil Dibuat',
                'Terima kasih telah memesan di '.Setting::brandName().'. Kami telah menerima permintaan reservasi Anda dan saat ini menunggu konfirmasi serta verifikasi pembayaran.',
            ],
            'payment_confirmed' => [
                'Pembayaran Berhasil Dikonfirmasi',
                'Pembayaran untuk reservasi Anda telah kami terima dan terverifikasi. Simak panduan sesi di bawah ini agar pengalaman foto Anda berjalan lancar.',
            ],
            'confirmed' => [
                'Reservasi Anda Telah Dikonfirmasi',
                'Slot jadwal Anda sudah diamankan oleh tim kami. Mohon perhatikan detail dan panduan kedatangan atau koordinasi berikut.',
            ],
            'studio_reminder' => [
                'Pengingat Jadwal Sesi Studio',
                'Jadwal sesi self-photo studio Anda akan segera tiba. Pastikan Anda sudah siap dan memperhatikan batas waktu kehadiran.',
            ],
            'completed' => [
                'Terima Kasih! Sesi Foto Telah Selesai',
                'Sesi self-photo Anda telah selesai. Kami sedang menyiapkan hasil foto Anda dan akan segera mengirimkannya sesuai jenis layanan.',
            ],
            'results_ready' => [
                'Hasil Foto Anda Siap Diunduh',
                'Kabar baik! Berkas hasil foto Anda sudah diunggah dan dapat diunduh melalui tautan aman di bawah ini.',
            ],
            'cancelled' => [
                'Reservasi Telah Dibatalkan',
                'Reservasi Anda telah dibatalkan dan slot jadwal terkait telah dibuka kembali. Jika ada pertanyaan atau ingin menjadwalkan ulang, silakan hubungi kami.',
            ],
            'payment_rejected' => [
                'Pembayaran Perlu Diperiksa Kembali',
                'Mohon maaf, bukti pembayaran yang Anda kirimkan belum dapat kami verifikasi. Silakan periksa alasan di bawah ini dan unggah ulang bukti pembayaran yang valid.',
            ],
            default => [
                'Pembaruan Status Reservasi',
                'Berikut adalah pembaruan terbaru terkait reservasi Anda di '.Setting::brandName().'.',
            ],
        };

        return new Content(
            view: 'emails.reservation-lifecycle',
            with: [
                'brandName' => Setting::brandName(),
                'headline' => $headline,
                'intro' => $intro,
                'studioAddress' => Setting::studioAddress(),
                'arrivalPolicy' => Setting::arrivalPolicy(),
                'isStudio' => $this->reservation->isStudio(),
                'isOnDemand' => $this->reservation->isOnDemand(),
                'scheduleDate' => $this->reservation->schedule?->date?->copy()->locale('id')->translatedFormat('d F Y') ?? '-',
                'scheduleTime' => $this->reservation->schedule?->time_range ?? '-',
                'totalFormatted' => 'Rp '.number_format((int) $this->reservation->total_price, 0, ',', '.'),
                'trackingUrl' => filled($this->reservation->tracking_token)
                    ? route('reservations.track.show', $this->reservation->tracking_token)
                    : null,
                'whatsappAdminUrl' => $this->reservation->whatsappAdminUrl(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
