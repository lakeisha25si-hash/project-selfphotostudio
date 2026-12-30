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
use App\Models\ReservationResultFile;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Services\ReservationNotificationService;
use App\Services\ReservationService;
use DateTimeImmutable;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
                'resultFiles',
            ])
            ->latest('id')
            ->paginate(10);

        $reservations->getCollection()->each(fn (Reservation $reservation): string => $reservation->ensureTrackingToken());

        $paymentMethods = PaymentMethod::cases();
        ['bankInfo' => $bankInfo, 'qrisImageUrl' => $qrisImageUrl] = $this->paymentDisplayData();
        $studioAddress = Setting::studioAddress();
        $arrivalPolicy = Setting::arrivalPolicy();

        return view('reservations.index', compact(
            'reservations',
            'paymentMethods',
            'bankInfo',
            'qrisImageUrl',
            'studioAddress',
            'arrivalPolicy',
        ));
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

        $rawDate = old('date', $request->query('date'));
        $hasExplicitDate = is_string($rawDate) && trim($rawDate) !== '';
        $selectedDate = $this->resolveSelectedDate($rawDate);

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

        // Bila dibuka tanpa tanggal eksplisit (mis. malam hari saat semua slot hari ini sudah lewat),
        // otomatis geser ke besok agar slot jam langsung siap dipilih.
        if (
            ! $hasExplicitDate
            && $initialService !== null
            && $selectedDate === today()->toDateString()
            && $initialSlots->isEmpty()
        ) {
            $selectedDate = today()->addDay()->toDateString();
            $initialSlots = $service->availableSchedulesFor($initialService->id, $selectedDate);
        }

        $initialAllSlots = $initialService !== null
            ? $service->schedulesForDateWithStatus($initialService->id, $selectedDate)
            : collect();

        ['bankInfo' => $bankInfo, 'qrisImageUrl' => $qrisImageUrl] = $this->paymentDisplayData();

        return view('reservations.create', compact(
            'services',
            'transportZones',
            'paymentMethods',
            'selectedPackageId',
            'selectedDate',
            'initialSlots',
            'initialAllSlots',
            'bankInfo',
            'qrisImageUrl',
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

        if ($request->boolean('include_unavailable')) {
            return response()->json([
                'slots' => $slots,
                'all_slots' => $service
                    ->schedulesForDateWithStatus((int) $validated['service_id'], $validated['date'])
                    ->values(),
            ]);
        }

        return response()->json([
            'slots' => $slots,
        ]);
    }

    /**
     * Simpan reservasi baru dari formulir pelanggan atau tamu tanpa login.
     */
    public function store(
        StoreReservationRequest $request,
        ReservationService $service,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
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

        $notifier->notifyCreated($reservation);

        if ($request->user() === null) {
            $token = $reservation->ensureTrackingToken();

            return redirect()
                ->route('reservations.track.show', ['token' => $token])
                ->with(
                    'success',
                    'Reservasi '.$reservation->code.' berhasil dibuat. Simpan kode booking ini untuk melacak status reservasi Anda.',
                );
        }

        return redirect()
            ->route('reservations.index')
            ->with('success', 'Reservasi '.$reservation->code.' berhasil dibuat. Menunggu konfirmasi admin.');
    }

    /**
     * Tampilkan formulir pelacakan reservasi publik menggunakan kode booking dan kontak.
     */
    public function showTrackForm(): View
    {
        return view('reservations.track');
    }

    /**
     * Verifikasi kode booking dan kontak (email atau telepon) lalu arahkan ke halaman pelacakan.
     */
    public function lookupTrack(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30'],
            'contact' => ['required', 'string', 'max:150'],
        ], [
            'code.required' => 'Kode booking wajib diisi.',
            'code.max' => 'Kode booking maksimal :max karakter.',
            'contact.required' => 'Email atau nomor telepon wajib diisi.',
            'contact.max' => 'Email atau nomor telepon maksimal :max karakter.',
        ]);

        $code = strtoupper(trim($validated['code']));
        $contact = trim($validated['contact']);

        $reservation = Reservation::query()
            ->with('user')
            ->where('code', $code)
            ->first();

        if ($reservation === null || ! $this->matchesReservationContact($reservation, $contact)) {
            return back()
                ->withInput()
                ->with('error', 'Kode booking atau kontak tidak cocok. Periksa kembali data Anda.');
        }

        $token = $reservation->ensureTrackingToken();

        return redirect()->route('reservations.track.show', ['token' => $token]);
    }

    /**
     * Tampilkan detail reservasi publik berdasarkan token pelacakan unik.
     */
    public function showTracked(string $token): View
    {
        $reservation = Reservation::query()
            ->where('tracking_token', $token)
            ->with([
                'user',
                'package.service',
                'schedule',
                'location',
                'payments' => fn ($q) => $q->latest('id'),
                'resultFiles',
            ])
            ->firstOrFail();

        $paymentMethods = PaymentMethod::cases();
        ['bankInfo' => $bankInfo, 'qrisImageUrl' => $qrisImageUrl] = $this->paymentDisplayData();
        $studioAddress = Setting::studioAddress();
        $arrivalPolicy = Setting::arrivalPolicy();

        return view('reservations.track-show', compact(
            'reservation',
            'paymentMethods',
            'bankInfo',
            'qrisImageUrl',
            'studioAddress',
            'arrivalPolicy',
        ));
    }

    /**
     * Konfirmasi pembayaran instan pada mode simulasi demo berdasarkan token pelacakan.
     */
    public function simulatePayment(
        Request $request,
        string $token,
        ReservationService $service,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
        $reservation = Reservation::query()
            ->where('tracking_token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['nullable', 'string', Rule::enum(PaymentMethod::class)],
        ], [
            'payment_method.enum' => 'Metode pembayaran yang dipilih tidak valid.',
        ]);

        $method = filled($validated['payment_method'] ?? null)
            ? PaymentMethod::from($validated['payment_method'])
            : null;

        try {
            $service->simulateInstantPayment($reservation, $method);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $notifier->notifyPaymentConfirmed($reservation->fresh());

        $redirectUrl = (
            $request->input('return_to') === 'index'
            && $request->user() !== null
            && $reservation->user_id === $request->user()->id
        )
            ? route('reservations.index')
            : route('reservations.track.show', ['token' => $reservation->tracking_token]);

        return redirect($redirectUrl)->with(
            'success',
            'Pembayaran berhasil dikonfirmasi (Mode Simulasi Demo)! Reservasi '.$reservation->code.' kini berstatus Dikonfirmasi.',
        );
    }

    /**
     * Unggah atau unggah ulang bukti pembayaran dari halaman pelacakan publik berbasis token.
     */
    public function storeTrackedPaymentProof(
        Request $request,
        string $token,
        ReservationService $service,
    ): RedirectResponse {
        $reservation = Reservation::query()
            ->where('tracking_token', $token)
            ->firstOrFail();

        $validated = $request->validate([
            'payment_method' => ['required', 'string', Rule::enum(PaymentMethod::class)],
            'proof_file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'payment_method.required' => 'Silakan pilih metode pembayaran.',
            'payment_method.enum' => 'Metode pembayaran yang dipilih tidak valid.',
            'proof_file.required' => 'Silakan pilih berkas bukti pembayaran terlebih dahulu.',
            'proof_file.file' => 'Bukti pembayaran harus berupa berkas yang valid.',
            'proof_file.mimes' => 'Bukti pembayaran harus berupa gambar JPG, JPEG, atau PNG.',
            'proof_file.max' => 'Ukuran bukti pembayaran maksimal 2 MB.',
        ]);

        if ($reservation->status === ReservationStatus::Cancelled) {
            return back()->with('error', 'Reservasi yang sudah dibatalkan tidak dapat diunggah bukti pembayarannya.');
        }

        if ($reservation->payments()->where('status', PaymentStatus::Paid->value)->exists()) {
            return back()->with('error', 'Pembayaran untuk reservasi ini sudah lunas.');
        }

        $service->uploadPaymentProof(
            $reservation,
            PaymentMethod::from($validated['payment_method']),
            $request->file('proof_file'),
        );

        return back()->with('success', 'Bukti pembayaran berhasil diunggah. Menunggu verifikasi admin.');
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
     * Unduh berkas hasil foto privat melalui URL bertanda tangan valid, admin, atau pemilik reservasi.
     */
    public function downloadResultFile(
        Request $request,
        Reservation $reservation,
        ReservationResultFile $result,
    ): StreamedResponse {
        abort_unless($result->reservation_id === $reservation->id, 404);

        $user = $request->user();
        $isAuthorized = $request->hasValidSignature()
            || ($user !== null && ($user->isAdmin() || $reservation->user_id === $user->id));

        abort_unless($isAuthorized, 403, 'Anda tidak memiliki akses untuk mengunduh berkas hasil foto ini.');
        abort_unless(Storage::disk('local')->exists($result->file_path), 404);

        return Storage::disk('local')->download($result->file_path, $result->original_name);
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
     * Data tampilan pembayaran non-tunai (rekening bank dan gambar QRIS demo).
     *
     * @return array{bankInfo: array{bank_name: string, bank_account_name: string, bank_account_number: string}, qrisImageUrl: string}
     */
    private function paymentDisplayData(): array
    {
        $bankInfo = Setting::bankInfo();
        if (blank($bankInfo['bank_name'] ?? null)) {
            $bankInfo['bank_name'] = 'BCA';
        }
        if (blank($bankInfo['bank_account_name'] ?? null)) {
            $bankInfo['bank_account_name'] = Setting::brandName().' Studio';
        }
        if (blank($bankInfo['bank_account_number'] ?? null)) {
            $bankInfo['bank_account_number'] = '1234-5678-9012';
        }

        return [
            'bankInfo' => $bankInfo,
            'qrisImageUrl' => asset('images/qris-kokoroom-demo.svg'),
        ];
    }

    /**
     * Periksa apakah kontak yang dimasukkan cocok dengan email atau nomor telepon reservasi.
     */
    private function matchesReservationContact(Reservation $reservation, string $contact): bool
    {
        $normalizedEmail = mb_strtolower(trim($contact));
        $reservationEmail = $reservation->displayCustomerEmail();

        if (str_contains($contact, '@')) {
            return $reservationEmail !== null
                && mb_strtolower(trim($reservationEmail)) === $normalizedEmail;
        }

        $contactPhone = $this->normalizePhoneDigits($contact);
        $reservationPhone = $this->normalizePhoneDigits($reservation->displayCustomerPhone());

        return $contactPhone !== null
            && $reservationPhone !== null
            && $contactPhone === $reservationPhone;
    }

    /**
     * Normalisasi nomor telepon ke digit saja dengan awalan 62 diubah menjadi 0 (minimal 8 digit).
     */
    private function normalizePhoneDigits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            return '0'.substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Pastikan tanggal terpilih valid dalam format Y-m-d serta berada dalam rentang hari ini s.d. batas pemesanan.
     */
    private function resolveSelectedDate(mixed $rawDate): string
    {
        $today = today()->toDateString();
        $horizonYears = max(1, (int) config('studio.booking_horizon_years', 5));
        $maxDate = today()->addYears($horizonYears)->toDateString();

        if (is_string($rawDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate) === 1) {
            $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $rawDate);

            if ($parsed !== false && $parsed->format('Y-m-d') === $rawDate && $rawDate >= $today && $rawDate <= $maxDate) {
                return $rawDate;
            }
        }

        return $today;
    }
}
