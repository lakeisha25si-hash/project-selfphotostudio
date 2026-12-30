<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'reservation_id',
    'source',
    'author_name',
    'author_email',
    'rating',
    'comment',
    'criticism',
    'suggestion',
    'is_published',
    'is_dummy',
])]
class Testimonial extends Model
{
    /**
     * Konversi tipe atribut.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_published' => 'boolean',
            'is_dummy' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeReal(Builder $query): Builder
    {
        return $query->where('is_dummy', false);
    }

    public function scopeDummy(Builder $query): Builder
    {
        return $query->where('is_dummy', true);
    }

    public function scopeFromReservation(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('source', 'reservation')->orWhereNotNull('reservation_id'));
    }

    public function scopeFromPublic(Builder $query): Builder
    {
        return $query->where('source', 'public')->whereNull('reservation_id');
    }

    public function displayAuthorName(): string
    {
        return $this->user?->name
            ?? (filled($this->author_name) ? $this->author_name : 'Pengunjung '.Setting::brandName());
    }

    public function isFromReservation(): bool
    {
        return $this->source === 'reservation' || $this->reservation_id !== null;
    }

    /**
     * Hitung rata-rata dan jumlah rating asli (hanya yang dipublikasikan dan bukan dummy).
     *
     * @return array{average: float|null, count: int}
     */
    public static function realRatingSummary(): array
    {
        $summary = static::query()
            ->published()
            ->real()
            ->selectRaw('COUNT(*) as aggregate_count, AVG(rating) as aggregate_avg')
            ->first();

        $count = (int) ($summary?->aggregate_count ?? 0);
        $average = $count > 0 && $summary?->aggregate_avg !== null
            ? round((float) $summary->aggregate_avg, 1)
            : null;

        return [
            'average' => $average,
            'count' => $count,
        ];
    }
}
