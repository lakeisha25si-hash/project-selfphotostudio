<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

#[Fillable(['reservation_id', 'file_path', 'original_name', 'mime_type', 'file_size', 'uploaded_by'])]
class ReservationResultFile extends Model
{
    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Buat URL unduhan bertanda tangan sementara untuk berkas hasil foto ini.
     */
    public function signedDownloadUrl(int $days = 14): string
    {
        return URL::temporarySignedRoute(
            'reservations.results.download',
            now()->addDays($days),
            [
                'reservation' => $this->reservation_id,
                'result' => $this->id,
            ],
        );
    }
}
