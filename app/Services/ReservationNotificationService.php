<?php

namespace App\Services;

use App\Mail\ReservationLifecycleMail;
use App\Models\Reservation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ReservationNotificationService
{
    public function notifyCreated(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'created');
    }

    public function notifyPaymentConfirmed(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'payment_confirmed');
    }

    public function notifyReservationConfirmed(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'confirmed');
    }

    public function notifyStudioReminder(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'studio_reminder');
    }

    public function notifySessionCompleted(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'completed');
    }

    public function notifyResultsReady(Reservation $reservation): bool
    {
        $reservation->load('resultFiles');

        return $this->sendEvent($reservation, 'results_ready');
    }

    public function notifyCancelled(Reservation $reservation): bool
    {
        return $this->sendEvent($reservation, 'cancelled');
    }

    public function notifyPaymentRejected(Reservation $reservation, ?string $reason = null): bool
    {
        return $this->sendEvent($reservation, 'payment_rejected', $reason);
    }

    /**
     * Kirim email siklus reservasi bila alamat email pelanggan valid dan tangani kegagalan transport secara aman.
     */
    private function sendEvent(Reservation $reservation, string $event, ?string $reason = null): bool
    {
        $reservation->loadMissing(['user', 'package.service', 'schedule', 'location', 'resultFiles']);

        $rawEmail = $reservation->displayCustomerEmail();
        $email = is_string($rawEmail) ? trim($rawEmail) : '';

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        $reservation->ensureTrackingToken();

        try {
            Mail::to($email)->send(new ReservationLifecycleMail($reservation, $event, $reason));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi reservasi.', [
                'reservation_id' => $reservation->id,
                'reservation_code' => $reservation->code,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
