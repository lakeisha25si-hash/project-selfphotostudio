<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    /**
     * Admin atau pemilik reservasi boleh melihat detail dan bukti pembayaran reservasi.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isAdmin() || $reservation->user_id === $user->id;
    }

    /**
     * Hanya pemilik reservasi yang boleh mengunggah bukti pembayaran.
     */
    public function uploadPaymentProof(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id;
    }

    /**
     * Hanya pemilik reservasi yang boleh mengirim ulasan.
     */
    public function createTestimonial(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id;
    }
}
