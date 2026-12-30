<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Requests\Reservation\StorePaymentProofRequest;
use App\Http\Requests\Reservation\StoreReservationRequest;
use App\Http\Requests\Reservation\StoreTestimonialRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\ReservationService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReservationController extends Controller
{
    /**
     * Tampilkan riwayat reservasi milik pelanggan yang sedang masuk.
     */
    public function index(Request $request): View
    {
        $reservations = $request->user()
            ->reservations()
            ->with([
                'package.service',
                'schedule',
                'location',
                'payments' => fn ($q) => $q->latest('id'),
                'testimonial',
            ])
            ->latest('id')
            ->paginate(10);

        $paymentMethods = PaymentMethod::cases();

        return view('reservations.index', compact('reservations', 'paymentMethods'));
    }

    /**
     * Tampilkan formulir pembuatan reservasi baru beserta slot jadwal awal.
     */
    public function create(Request $request, ReservationService $service): View
    {
        $services = Service::query()
            ->active()
            ->with([
                'packages' => fn ($q) => $q->active()->with('facilities')->orderBy('price'),
            ])
            ->orderBy('id')
            ->get();

        $transportZones = config('transport.zones', []);
        $paymentMethods = PaymentMethod::cases();

        $rawPackageId = old('package_id', $request->query('package'));
        $selectedPackageId = (is_int($rawPackageId) || is_string($rawPackageId))
            && filter_var($rawPackageId, FILTER_VALIDATE_INT) !== false
            && (int) $rawPackageId > 0
            ? (int) $rawPackageId
            : null;

        $selectedDate = $this->resolveSelectedDate(old('date', $request->query('date')));

        $initialService = $selectedPackageId !== null
            ? $services->first(fn (Service $item) => $item->packages->contains('id', $selectedPackageId))
            : null;

        if ($initialService === null) {
            $selectedPackageId = null;
            $initialService = $services->first(fn (Service $item) => $item->packages->isNotEmpty());
        }

        $initialSlots = $initialService !== null
            ? $service->availableSchedulesFor($initialService->id, $selectedDate)
            : collect();

        return view('reservations.create', compact(
            'services',
            'transportZones',
            'paymentMethods',
            'selectedPackageId',
            'selectedDate',
            'initialSlots',
        ));
    }

    /**
     * Kembalikan daftar slot jadwal yang tersedia dalam format JSON untuk layanan dan tanggal tertentu.
     */
    public function availableSlots(Request $request, ReservationService $service): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $slots = $service
            ->availableSchedulesFor((int) $validated['service_id'], $validated['date'])
            ->map(fn (Schedule $slot): array => [
                'id' => $slot->id,
                'time_range' => $slot->time_range,
                'start_time' => substr($slot->start_time, 0, 5),
                'end_time' => substr($slot->end_time, 0, 5),
            ])
            ->values();

        return response()->json([
            'slots' => $slots,
        ]);
    }

    /**
     * Simpan reservasi baru dari formulir pelanggan.
     */
    public function store(StoreReservationRequest $request, ReservationService $service): RedirectResponse
    {
        try {
            $reservation = $service->createReservation(
                $request->user(),
                $request->validated(),
                $request->file('proof_file'),
            );
        } catch (DomainException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('reservations.index')
            ->with('success', 'Reservasi '.$reservation->code.' berhasil dibuat. Menunggu konfirmasi admin.');
    }

    /**
     * Unggah atau unggah ulang bukti pembayaran untuk reservasi milik pelanggan.
     */
    public function storePaymentProof(
        StorePaymentProofRequest $request,
        Reservation $reservation,
        ReservationService $service,
    ): RedirectResponse {
        Gate::authorize('uploadPaymentProof', $reservation);

        if ($reservation->status === ReservationStatus::Cancelled) {
            return back()->with('error', 'Reservasi yang sudah dibatalkan tidak dapat diunggah bukti pembayarannya.');
        }

        if ($reservation->payments()->where('status', PaymentStatus::Paid->value)->exists()) {
            return back()->with('error', 'Pembayaran untuk reservasi ini sudah lunas.');
        }

        $service->uploadPaymentProof(
            $reservation,
            PaymentMethod::from($request->validated('payment_method')),
            $request->file('proof_file'),
        );

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
    }

    /**
     * Tampilkan berkas bukti pembayaran dari penyimpanan privat untuk pemilik reservasi atau admin.
     */
    public function showPaymentProof(Reservation $reservation, Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $reservation);

        abort_unless(
            $payment->reservation_id === $reservation->id
            && filled($payment->proof_file)
            && Storage::disk('local')->exists($payment->proof_file),
            404,
        );

        return Storage::disk('local')->response($payment->proof_file);
    }

    /**
     * Simpan ulasan pelanggan untuk reservasi yang telah selesai.
     */
    public function storeTestimonial(StoreTestimonialRequest $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('createTestimonial', $reservation);

        if ($reservation->status !== ReservationStatus::Completed) {
            return back()->with('error', 'Ulasan hanya dapat diberikan setelah sesi reservasi selesai.');
        }

        if ($reservation->testimonial()->exists()) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk reservasi ini.');
        }

        $validated = $request->validated();

        Testimonial::query()->create([
            'user_id' => $request->user()->id,
            'reservation_id' => $reservation->id,
            'source' => 'reservation',
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'criticism' => $validated['criticism'] ?? null,
            'suggestion' => $validated['suggestion'] ?? null,
            'is_published' => false,
            'is_dummy' => false,
        ]);

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim dan menunggu moderasi admin.');
    }

    /**
     * Pastikan tanggal terpilih valid dalam format Y-m-d; jika tidak, gunakan tanggal hari ini.
     */
    private function resolveSelectedDate(mixed $rawDate): string
    {
        if (is_string($rawDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $rawDate);

            if ($parsed !== false && $parsed->format('Y-m-d') === $rawDate) {
                return $rawDate;
            }
        }

        return today()->toDateString();
    }
}
