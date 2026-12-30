<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreReservationResultsRequest;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ReservationResultFile;
use App\Models\Schedule;
use App\Models\Service;
use App\Services\ReservationNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class ReservationController extends Controller
{
    /**
     * Tampilkan daftar reservasi pelanggan dengan pencarian, filter status, dan filter layanan.
     */
    public function index(Request $request): View
    {
        $rawSearch = $request->query('q', '');
        $search = is_scalar($rawSearch) ? trim((string) $rawSearch) : '';

        $rawStatus = $request->query('status', '');
        $selectedStatus = is_scalar($rawStatus) ? ReservationStatus::tryFrom((string) $rawStatus) : null;

        $serviceParam = $request->query('service');
        $selectedServiceId = (is_int($serviceParam) || is_string($serviceParam))
            && filter_var($serviceParam, FILTER_VALIDATE_INT) !== false
            && (int) $serviceParam > 0
            ? (int) $serviceParam
            : null;

        $reservationsQuery = Reservation::query()
            ->with([
                'user',
                'package.service',
                'schedule',
                'location',
                'payments' => fn ($q) => $q->with('verifier')->latest('id'),
                'resultFiles',
            ]);

        if ($search !== '') {
            $reservationsQuery->where(function (Builder $query) use ($search): void {
                $query->where('code', 'like', '%'.$search.'%')
                    ->orWhere('customer_name', 'like', '%'.$search.'%')
                    ->orWhere('customer_email', 'like', '%'.$search.'%')
                    ->orWhere('customer_phone', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($selectedStatus !== null) {
            $reservationsQuery->where('status', $selectedStatus->value);
        }

        if ($selectedServiceId !== null) {
            $reservationsQuery->whereHas('package', fn (Builder $query) => $query->where('service_id', $selectedServiceId));
        }

        $reservations = $reservationsQuery
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $services = Service::query()->orderBy('id')->get();
        $statuses = ReservationStatus::cases();

        return view('admin.reservations.index', compact(
            'reservations',
            'services',
            'statuses',
            'search',
            'selectedStatus',
            'selectedServiceId',
        ));
    }

    /**
     * Konfirmasi reservasi yang masih menunggu.
     */
    public function confirm(Reservation $reservation, ReservationNotificationService $notifier): RedirectResponse
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            return back()->with('error', 'Hanya reservasi berstatus menunggu yang dapat dikonfirmasi.');
        }

        $reservation->update(['status' => ReservationStatus::Confirmed]);
        $notifier->notifyReservationConfirmed($reservation);

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil dikonfirmasi.');
    }

    /**
     * Tolak atau batalkan reservasi dan buka kembali slot jadwal terkait secara atomik.
     */
    public function cancel(Reservation $reservation, ReservationNotificationService $notifier): RedirectResponse
    {
        if (in_array($reservation->status, [ReservationStatus::Completed, ReservationStatus::Cancelled], true)) {
            return back()->with('error', 'Reservasi yang sudah selesai atau dibatalkan tidak dapat ditolak.');
        }

        DB::transaction(function () use ($reservation): void {
            $schedule = Schedule::query()
                ->whereKey($reservation->schedule_id)
                ->lockForUpdate()
                ->first();

            $reservation->update(['status' => ReservationStatus::Cancelled]);

            if ($schedule !== null) {
                $schedule->update(['is_available' => true]);
            }
        });

        $notifier->notifyCancelled($reservation);

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil ditolak dan slot jadwal dibuka kembali.');
    }

    /**
     * Tandai reservasi terkonfirmasi sebagai selesai.
     */
    public function complete(Reservation $reservation, ReservationNotificationService $notifier): RedirectResponse
    {
        if ($reservation->status !== ReservationStatus::Confirmed) {
            return back()->with('error', 'Hanya reservasi yang sudah dikonfirmasi yang dapat ditandai selesai.');
        }

        $reservation->update(['status' => ReservationStatus::Completed]);
        $notifier->notifySessionCompleted($reservation);

        return back()->with('success', 'Reservasi '.$reservation->code.' berhasil ditandai selesai.');
    }

    /**
     * Verifikasi pembayaran pelanggan menjadi lunas atau ditolak beserta catatan auditnya.
     */
    public function verifyPayment(
        VerifyPaymentRequest $request,
        Payment $payment,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
        $status = PaymentStatus::from($request->validated('status'));
        $verifiedAt = now();
        $payment->loadMissing('reservation');

        if ($status === PaymentStatus::Paid) {
            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => $verifiedAt,
                'verified_by' => $request->user()->id,
                'verified_at' => $verifiedAt,
                'rejection_reason' => null,
            ]);

            if ($payment->reservation !== null) {
                $notifier->notifyPaymentConfirmed($payment->reservation);
            }

            return back()->with('success', 'Pembayaran berhasil diverifikasi sebagai lunas.');
        }

        $reason = $request->validated('rejection_reason');

        $payment->update([
            'status' => PaymentStatus::Rejected,
            'paid_at' => null,
            'verified_by' => $request->user()->id,
            'verified_at' => $verifiedAt,
            'rejection_reason' => $reason,
        ]);

        if ($payment->reservation !== null) {
            $notifier->notifyPaymentRejected($payment->reservation, $reason);
        }

        return back()->with('success', 'Pembayaran ditandai ditolak.');
    }

    /**
     * Unggah berkas hasil foto privat untuk reservasi dan opsional kirim email pemberitahuan ke pelanggan.
     */
    public function storeResults(
        StoreReservationResultsRequest $request,
        Reservation $reservation,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
        $files = $request->file('files', []);
        $storedPaths = [];

        try {
            DB::transaction(function () use ($request, $reservation, $files, &$storedPaths): void {
                foreach ($files as $file) {
                    $path = $file->store('reservation-results/'.$reservation->id, 'local');

                    if ($path === false) {
                        throw new \RuntimeException('Gagal menyimpan berkas hasil foto.');
                    }

                    $storedPaths[] = $path;

                    $reservation->resultFiles()->create([
                        'file_path' => $path,
                        'original_name' => basename($file->getClientOriginalName()),
                        'mime_type' => $file->getMimeType() ?? $file->getClientMimeType(),
                        'file_size' => (int) ($file->getSize() ?: 0),
                        'uploaded_by' => $request->user()?->id,
                    ]);
                }
            });
        } catch (Throwable) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            return back()->with('error', 'Gagal mengunggah berkas hasil foto. Silakan coba kembali.');
        }

        $count = count($storedPaths);

        if ($request->boolean('send_email', true)) {
            $reservation->load('resultFiles');
            $sent = $notifier->notifyResultsReady($reservation);

            return back()->with(
                'success',
                $sent
                    ? "{$count} berkas hasil foto berhasil diunggah dan notifikasi email telah dikirim ke pelanggan."
                    : "{$count} berkas hasil foto berhasil diunggah, namun email notifikasi belum dapat dikirim.",
            );
        }

        return back()->with('success', "{$count} berkas hasil foto berhasil diunggah.");
    }

    /**
     * Hapus satu berkas hasil foto dari penyimpanan privat dan basis data.
     */
    public function destroyResult(Reservation $reservation, ReservationResultFile $result): RedirectResponse
    {
        abort_unless($result->reservation_id === $reservation->id, 404);

        if (filled($result->file_path) && Storage::disk('local')->exists($result->file_path)) {
            Storage::disk('local')->delete($result->file_path);
        }

        $result->delete();

        return back()->with('success', 'Berkas hasil foto berhasil dihapus.');
    }

    /**
     * Kirim ulang email berisi tautan aman hasil foto ke pelanggan.
     */
    public function sendResultsEmail(
        Reservation $reservation,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
        if ($reservation->resultFiles()->doesntExist()) {
            return back()->with('error', 'Belum ada berkas hasil foto yang diunggah untuk reservasi ini.');
        }

        $reservation->load('resultFiles');
        $sent = $notifier->notifyResultsReady($reservation);

        if (! $sent) {
            return back()->with('error', 'Email tautan hasil foto gagal dikirim. Pastikan email pelanggan valid.');
        }

        return back()->with('success', 'Email tautan hasil foto berhasil dikirim ke pelanggan.');
    }

    /**
     * Kirim email pengingat jadwal sesi Studio ke pelanggan untuk reservasi yang telah dikonfirmasi.
     */
    public function sendStudioReminder(
        Reservation $reservation,
        ReservationNotificationService $notifier,
    ): RedirectResponse {
        $reservation->loadMissing('package.service');

        if (! $reservation->isStudio() || $reservation->status !== ReservationStatus::Confirmed) {
            return back()->with('error', 'Pengingat jadwal hanya dapat dikirim untuk reservasi Studio yang berstatus dikonfirmasi.');
        }

        $sent = $notifier->notifyStudioReminder($reservation);

        if (! $sent) {
            return back()->with('error', 'Email pengingat jadwal studio gagal dikirim. Pastikan email pelanggan valid.');
        }

        return back()->with('success', 'Email pengingat jadwal studio berhasil dikirim ke pelanggan.');
    }
}
