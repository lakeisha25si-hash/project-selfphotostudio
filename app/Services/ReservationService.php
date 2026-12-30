<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationLocation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ReservationService
{
    /**
     * Pastikan tanggal dalam rentang hari ini s.d. 5 tahun ke depan memiliki slot standar
     * bila belum ada jadwal sama sekali untuk layanan tersebut.
     */
    public function ensureSchedulesForDate(int $serviceId, string $date): void
    {
        $today = today()->toDateString();
        $horizonYears = max(1, (int) config('studio.booking_horizon_years', 5));
        $maxDate = today()->addYears($horizonYears)->toDateString();

        if ($date < $today || $date > $maxDate) {
            return;
        }

        $alreadySeeded = Schedule::query()
            ->where('service_id', $serviceId)
            ->whereDate('date', $date)
            ->exists();

        if ($alreadySeeded) {
            return;
        }

        $service = Service::query()->find($serviceId);

        if ($service === null || ! $service->is_active) {
            return;
        }

        $defaultSlots = config('studio.default_slots.'.$service->type->value, []);

        foreach ($defaultSlots as [$start, $end]) {
            Schedule::query()->firstOrCreate(
                [
                    'service_id' => $service->id,
                    'date' => $date,
                    'start_time' => strlen($start) === 5 ? $start.':00' : $start,
                ],
                [
                    'end_time' => strlen($end) === 5 ? $end.':00' : $end,
                    'is_available' => true,
                ],
            );
        }
    }

    /**
     * Ambil daftar slot jadwal yang masih tersedia untuk layanan dan tanggal tertentu.
     *
     * @return Collection<int, Schedule>
     */
    public function availableSchedulesFor(int $serviceId, string $date): Collection
    {
        $today = today()->toDateString();
        $horizonYears = max(1, (int) config('studio.booking_horizon_years', 5));
        $maxDate = today()->addYears($horizonYears)->toDateString();

        if ($date < $today || $date > $maxDate) {
            return collect();
        }

        $this->ensureSchedulesForDate($serviceId, $date);

        $query = Schedule::query()
            ->where('service_id', $serviceId)
            ->whereDate('date', $date)
            ->available()
            ->whereDoesntHave('activeReservation');

        if ($date === $today) {
            $query->where('start_time', '>', now()->format('H:i:s'));
        }

        return $query->orderBy('start_time')->get();
    }

    /**
     * Ambil seluruh slot jadwal pada layanan dan tanggal tertentu beserta status ketersediaannya.
     *
     * @return Collection<int, array{
     *     id: int,
     *     time_range: string,
     *     start_time: string,
     *     end_time: string,
     *     is_available: bool,
     *     is_booked: bool,
     *     is_past: bool,
     *     selectable: bool,
     * }>
     */
    public function schedulesForDateWithStatus(int $serviceId, string $date): Collection
    {
        $today = today()->toDateString();
        $nowTime = now()->format('H:i:s');
        $horizonYears = max(1, (int) config('studio.booking_horizon_years', 5));
        $maxDate = today()->addYears($horizonYears)->toDateString();

        if ($date >= $today && $date <= $maxDate) {
            $this->ensureSchedulesForDate($serviceId, $date);
        }

        return Schedule::query()
            ->where('service_id', $serviceId)
            ->whereDate('date', $date)
            ->with('activeReservation')
            ->orderBy('start_time')
            ->get()
            ->map(function (Schedule $schedule) use ($date, $today, $nowTime): array {
                $isPast = $date < $today || ($date === $today && $schedule->start_time <= $nowTime);
                $isBooked = $schedule->activeReservation !== null;
                $isAvailable = (bool) $schedule->is_available;
                $selectable = ! $isPast && ! $isBooked && $isAvailable;

                return [
                    'id' => $schedule->id,
                    'time_range' => $schedule->time_range,
                    'start_time' => substr($schedule->start_time, 0, 5),
                    'end_time' => substr($schedule->end_time, 0, 5),
                    'is_available' => $isAvailable,
                    'is_booked' => $isBooked,
                    'is_past' => $isPast,
                    'selectable' => $selectable,
                ];
            });
    }

    /**
     * Buat reservasi baru beserta lokasi (jika On-Demand) dan catatan pembayaran awal secara atomik.
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws DomainException
     */
    public function createReservation(?User $user, array $validated, ?UploadedFile $proofFile): Reservation
    {
        $proofPath = null;

        if ($proofFile !== null) {
            $storedPath = $proofFile->store('payment-proofs', 'local');

            if ($storedPath === false) {
                throw new RuntimeException('Gagal menyimpan bukti pembayaran.');
            }

            $proofPath = $storedPath;
        }

        try {
            return DB::transaction(function () use ($user, $validated, $proofPath): Reservation {
                $schedule = Schedule::query()
                    ->whereKey($validated['schedule_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $package = Package::query()
                    ->with('service')
                    ->findOrFail($validated['package_id']);

                $scheduleDate = $schedule->date->toDateString();
                $today = today()->toDateString();
                $isPastSchedule = $scheduleDate < $today
                    || ($scheduleDate === $today && $schedule->start_time <= now()->format('H:i:s'));

                if (
                    ! $package->is_active
                    || ! $package->service?->is_active
                    || $schedule->service_id !== $package->service_id
                    || $schedule->is_available !== true
                    || $schedule->activeReservation()->exists()
                    || $isPastSchedule
                ) {
                    throw new DomainException('Slot baru saja dipesan orang lain. Silakan pilih jam lain.');
                }

                $requiresLocation = $package->service->type->requiresLocation();
                $district = (string) ($validated['district'] ?? '');
                $transportFee = $requiresLocation
                    ? (int) config("transport.zones.{$district}.fee", 0)
                    : 0;
                $totalPrice = $package->price + $transportFee;

                $reservation = Reservation::query()->create([
                    'code' => $this->generateUniqueCode(),
                    'tracking_token' => $this->generateUniqueTrackingToken(),
                    'user_id' => $user?->id,
                    'customer_name' => filled($validated['customer_name'] ?? null)
                        ? trim((string) $validated['customer_name'])
                        : $user?->name,
                    'customer_email' => filled($validated['customer_email'] ?? null)
                        ? trim((string) $validated['customer_email'])
                        : $user?->email,
                    'customer_phone' => filled($validated['customer_phone'] ?? null)
                        ? trim((string) $validated['customer_phone'])
                        : $user?->phone,
                    'package_id' => $package->id,
                    'schedule_id' => $schedule->id,
                    'total_price' => $totalPrice,
                    'status' => ReservationStatus::Pending,
                    'customer_note' => $validated['customer_note'] ?? null,
                ]);

                if ($requiresLocation) {
                    ReservationLocation::query()->create([
                        'reservation_id' => $reservation->id,
                        'address' => $validated['address'],
                        'district' => $district,
                        'setup_note' => $validated['setup_note'] ?? null,
                        'transport_fee' => $transportFee,
                    ]);
                }

                Payment::query()->create([
                    'reservation_id' => $reservation->id,
                    'method' => PaymentMethod::from($validated['payment_method']),
                    'amount' => $totalPrice,
                    'proof_file' => $proofPath,
                    'status' => PaymentStatus::Pending,
                ]);

                $schedule->update(['is_available' => false]);

                return $reservation;
            });
        } catch (Throwable $e) {
            if ($proofPath !== null) {
                Storage::disk('local')->delete($proofPath);
            }

            if ($e instanceof UniqueConstraintViolationException && str_contains($e->getMessage(), 'active_schedule_id')) {
                throw new DomainException('Slot baru saja dipesan orang lain. Silakan pilih jam lain.', 0, $e);
            }

            throw $e;
        }
    }

    /**
     * Unggah bukti pembayaran baru untuk reservasi yang sudah ada.
     */
    public function uploadPaymentProof(Reservation $reservation, PaymentMethod $method, UploadedFile $proofFile): Payment
    {
        $path = $proofFile->store('payment-proofs', 'local');

        if ($path === false) {
            throw new RuntimeException('Gagal menyimpan bukti pembayaran.');
        }

        try {
            return Payment::query()->create([
                'reservation_id' => $reservation->id,
                'method' => $method,
                'amount' => $reservation->total_price,
                'proof_file' => $path,
                'status' => PaymentStatus::Pending,
            ]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);

            throw $e;
        }
    }

    /**
     * Konfirmasi pembayaran instan pada mode simulasi demo secara atomik.
     *
     * @throws DomainException
     */
    public function simulateInstantPayment(Reservation $reservation, ?PaymentMethod $method = null): Payment
    {
        return DB::transaction(function () use ($reservation, $method): Payment {
            $locked = Reservation::query()
                ->whereKey($reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === ReservationStatus::Cancelled) {
                throw new DomainException('Reservasi yang sudah dibatalkan tidak dapat dibayar.');
            }

            if ($locked->payments()->where('status', PaymentStatus::Paid->value)->exists()) {
                throw new DomainException('Pembayaran untuk reservasi ini sudah lunas.');
            }

            $payment = $locked->payments()
                ->where('status', PaymentStatus::Pending->value)
                ->latest('id')
                ->first();

            $now = now();

            if ($payment !== null) {
                $attributes = [
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $now,
                    'verified_at' => $now,
                ];

                if ($method !== null) {
                    $attributes['method'] = $method;
                }

                $payment->update($attributes);
            } else {
                $payment = Payment::query()->create([
                    'reservation_id' => $locked->id,
                    'method' => $method ?? PaymentMethod::Transfer,
                    'amount' => $locked->total_price,
                    'proof_file' => null,
                    'status' => PaymentStatus::Paid,
                    'paid_at' => $now,
                    'verified_at' => $now,
                ]);
            }

            if ($locked->status === ReservationStatus::Pending) {
                $locked->update(['status' => ReservationStatus::Confirmed]);
            }

            return $payment;
        });
    }

    /**
     * Buat kode reservasi unik dengan format BK-XXXXXX.
     */
    private function generateUniqueCode(): string
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = 'BK-'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            if (! Reservation::query()->where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode reservasi unik.');
    }

    /**
     * Buat token pelacakan unik sepanjang 40 karakter.
     */
    private function generateUniqueTrackingToken(): string
    {
        $token = Str::random(40);

        while (Reservation::query()->where('tracking_token', $token)->exists()) {
            $token = Str::random(40);
        }

        return $token;
    }
}
